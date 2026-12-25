<?php
// SPDX-License-Identifier: GPL-2.0-or-later
namespace Bredc\Plugin\Content\Bredcshortlinks;

defined('_JEXEC') or die;
use Bredc\Component\Bredcshortlinks\Administrator\Policy;

use Bredc\Component\Bredcshortlinks\Administrator\{LinkRules, LinkStore};
use Joomla\Database\DatabaseInterface;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

final class ArticleLinks
{
    public function __construct(private DatabaseInterface $db) {}

    public function linked(int $article, bool $includeDeleted = false): array
    {
        return $this->db->setQuery('SELECT l.* FROM #__bredcshortlinks_links l
            JOIN #__bredcshortlinks_articles a ON a.link_id=l.id
            WHERE ' . ($includeDeleted ? '' : 'l.deleted=0 AND ') . 'a.article_id=' . $article . ' ORDER BY l.id')->loadObjectList('id');
    }

    public function permitted(int $owner, array $ids, bool $lock=false): array
    {
        if (!$ids) return [];
        $ids = array_unique(array_map('intval',$ids));
        $rows = $this->db->setQuery('SELECT * FROM #__bredcshortlinks_links WHERE owner_id='.$owner
            .' AND deleted=0 AND blocked=0 AND published=1 AND (ends_at IS NULL OR ends_at>UTC_TIMESTAMP()) AND id IN ('
            .implode(',',$ids).') ORDER BY id'.($lock?' FOR UPDATE':''))->loadObjectList('id');
        if (count($rows)!==count($ids)) throw new \InvalidArgumentException();
        return $rows;
    }

    public function destinations(array $rows): array
    {
        if (count($rows) > 20) {
            throw new \InvalidArgumentException();
        }
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !is_string($row['destination'] ?? '') || !is_string($row['alias'] ?? '')) {
                throw new \InvalidArgumentException();
            }
            $url = trim($row['destination'] ?? '');
            $alias = trim($row['alias'] ?? '');
            if ($url === '' && $alias === '') {
                continue;
            }
            if (!LinkRules::validUrl($url) || ($alias !== '' && !LinkRules::validAlias($alias))
                || (!empty($result[$url]) && $alias !== '' && $result[$url] !== $alias)) {
                throw new \InvalidArgumentException();
            }
            $result[$url] = $alias ?: ($result[$url] ?? '');
        }
        return $result;
    }

    // Recheck the plan under locks once Joomla has assigned the article ID.
    public function plan(int $article, int $owner, array $urls): array
    {
        $attached = [];
        foreach ($article ? $this->linked($article) : [] as $link) {
            $attached[$link->destination] = $link;
        }
        $pending = $aliases = [];
        foreach ($urls as $url => $alias) {
            $link = $attached[$url] ?? $this->db->setQuery('SELECT id, alias FROM #__bredcshortlinks_links
                WHERE deleted=0 AND owner_id=' . $owner . ' AND BINARY destination=' . $this->db->quote($url)
                . ' ORDER BY id LIMIT 1')->loadObject();
            if ($alias !== '' && (isset($aliases[$alias]) || ($link ? $link->alias !== $alias :
                $this->db->setQuery('SELECT id FROM #__bredcshortlinks_links WHERE alias=' . $this->db->quote($alias))->loadResult()))) {
                throw new \InvalidArgumentException();
            }
            $aliases[$alias] = true;
            if (!isset($attached[$url])) {
                $pending[$url] = (int) ($link->id ?? 0);
            }
        }
        return $pending;
    }

    public function save(int $article, int $owner, array $urls, array $remove = [], array $attach = [], string $title = ''): void
    {
        if ($article < 1 || $owner < 1) {
            throw new \InvalidArgumentException();
        }
        $db = $this->db;
        $db->transactionStart(true);
        try {
            foreach (['#__content' => $article, '#__users' => $owner] as $table => $id) {
                if (!$db->setQuery("SELECT id FROM $table WHERE id=$id FOR UPDATE")->loadResult()) {
                    throw new \RuntimeException();
                }
            }
            $chosen = $this->permitted($owner,$attach,true);
            if ($chosen) {
                $existing = $this->linked($article,true);
                foreach ($chosen as $id=>$row) {
                    $pair = (object)['article_id'=>$article,'link_id'=>$id];
                    if (!isset($existing[$id]) && !$db->insertObject('#__bredcshortlinks_articles',$pair)) throw new \RuntimeException();
                }
                $remove = array_diff($remove,array_keys($chosen));
            }
            // Unlink only from this saved article. Explicit additions on this save take precedence.
            if ($remove) {
                $attached = $this->linked($article, true);
                foreach (array_unique(array_map('intval', $remove)) as $id) {
                    if (isset($attached[$id]) && !isset($urls[$attached[$id]->destination])) {
                        $db->setQuery('DELETE FROM #__bredcshortlinks_articles WHERE article_id=' . $article
                            . ' AND link_id=' . $id)->execute();
                    }
                }
            }
            foreach ($this->plan($article, $owner, $urls) as $url => $id) {
                if (!$id) {
                    if ((new LinkStore($db))->create($owner, $url, $urls[$url], ['title'=>$title]) !== 'SAVED') {
                        throw new \RuntimeException();
                    }
                    $id = (int) $db->insertid();
                }
                $pair = (object) ['article_id' => $article, 'link_id' => $id];
                if (!$id || !$db->insertObject('#__bredcshortlinks_articles', $pair)) {
                    throw new \RuntimeException();
                }
            }
            $db->transactionCommit(true);
        } catch (\Throwable $error) {
            $db->transactionRollback(true);
            throw $error;
        }
    }

    public function detach(int $article): void
    {
        $this->db->setQuery('DELETE FROM #__bredcshortlinks_articles WHERE article_id=' . $article)->execute();
    }

    public static function routes(object $app, string $alias, string $language = ''): array
    {
        // Explicitly request all languages. SiteMenu otherwise hides other article languages.
        $menu = $app->getMenu('site');
        $items = (method_exists($app, 'isClient') && $app->isClient('site')
            ? $menu->getItems(['component', 'language'], ['com_bredcshortlinks', null])
            : $menu->getItems('component', 'com_bredcshortlinks')) ?: [];
        $tag = $language && $language !== '*' ? $language : ($items ? $app->getLanguage()->getTag() : '*');
        $rank = static fn ($item) => match ($item->language ?? '*') {
            $tag => 0, '*' => 1, default => 2,
        };
        usort($items, static fn ($a, $b) => $rank($a) <=> $rank($b));
        $routes = [];
        foreach ($items as $item) {
            if (($item->query['view'] ?? '') !== 'go' || (int) $item->access !== 1) continue;
            $lang = $item->language ?? '*';
            $routes[] = Route::link('site', 'index.php?option=com_bredcshortlinks&view=go&Itemid='
                . (int) $item->id . '&code=' . $alias . ($lang === '*' ? '' : '&lang=' . rawurlencode($lang)), false, 0, true);
        }
        return $routes ?: [Uri::root() . 'index.php?option=com_bredcshortlinks&view=go&code=' . $alias];
    }

    public static function shortUrl(object $app, string $alias, string $language = ''): string
    {
        return self::routes($app, $alias, $language)[0];
    }

    public static function render(string $html, array $links, callable $route): string
    {
        // Skip markup, comments and existing links, including their text.
        $pattern = '~(?:<!--.*?-->|<(a|script|style|pre|code|textarea)\b[^>]*>.*?</\1\s*>|<(?:"[^"]*"|\'[^\']*\'|[^\'">])*>)'
            . '(*SKIP)(*F)|\{bredcshortlinks\s+id\s+([1-9][0-9]{0,18})(?:\s+text=(?:"([^"{}<>]{1,240})"|&quot;([^{}<>]{1,240}?)&quot;))?\}~is';
        return preg_replace_callback($pattern, static function ($match) use ($links, $route) {
            $link = $links[$match[2]] ?? null;
            if (!$link || !Policy::available($link) || !LinkRules::validAlias($link->alias)
                || !LinkRules::validUrl($link->destination)) {
                return '';
            }
            $url = htmlspecialchars($route($link->alias), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $text = trim(($match[3] ?? '') !== '' ? $match[3] : ($match[4] ?? ''));
            $label = $text === '' ? $url : htmlspecialchars(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            return '<a href="' . $url . '">' . $label . '</a>';
        }, $html) ?? $html;
    }
}

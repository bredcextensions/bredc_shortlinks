<?php
namespace Bredc\Component\Bredcshortlinks\Site\Controller;

defined('_JEXEC') or die;

use Bredc\Component\Bredcshortlinks\Site\LinkRules;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

final class DisplayController extends BaseController
{
    private const TABLE = '#__bredcshortlinks_links';
    private const COMPONENT = 'com_bredcshortlinks';

    private function owner(string $permission): int
    {
        $user = $this->app->getIdentity();
        if ($user->guest || !$user->id || !$user->authorise($permission, self::COMPONENT)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        return (int) $user->id;
    }

    private function shortUrl(string $alias): string
    {
        $items = $this->app->getMenu()->getItems('component', self::COMPONENT) ?: [];
        foreach ($items as $item) {
            if (($item->query['view'] ?? '') === 'go' && (int) $item->access === 1) {
                return Route::_('index.php?option=' . self::COMPONENT . '&view=go&Itemid='
                    . (int) $item->id . '&code=' . $alias, false, 0, true);
            }
        }
        return Uri::root() . 'index.php?option=' . self::COMPONENT . '&view=go&code=' . $alias;
    }

    public function display($cachable = false, $urlparams = [])
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $this->app->setHeader('Cache-Control', 'private, no-store', true);
        if ($this->input->getCmd('view') === 'go') {
            $code = $this->input->get('code', '', 'raw');
            if (is_string($code) && LinkRules::validAlias($code)) {
                $url = $db->setQuery('SELECT destination FROM ' . self::TABLE
                    . ' WHERE published = 1 AND alias = ' . $db->quote($code))->loadResult();
                if (is_string($url) && LinkRules::validUrl($url)) {
                    $this->app->redirect($url, 302);
                    return $this;
                }
            }
            throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
        }

        $owner = $this->owner('core.create');
        $canDisable = $this->app->getIdentity()->authorise('core.edit.own', self::COMPONENT);
        $items = $db->setQuery('SELECT id, alias, destination, published FROM ' . self::TABLE
            . ' WHERE owner_id = ' . $owner . ' ORDER BY id DESC')->loadObjectList();
        $action = Uri::root() . 'index.php?option=' . self::COMPONENT . '&Itemid=' . $this->input->getInt('Itemid');
        require JPATH_SITE . '/components/com_bredcshortlinks/tmpl/links/default.php';
        return $this;
    }

    public function save(): void
    {
        $owner = $this->owner('core.create');
        $this->checkToken('post');
        $post = $this->input->post;
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $message = 'SAVED';
        if ($post->getCmd('operation') === 'disable') {
            $this->owner('core.edit.own');
            $db->setQuery('UPDATE ' . self::TABLE . ' SET published = 0 WHERE owner_id = '
                . $owner . ' AND id = ' . $post->getInt('id'))->execute();
            $message = 'DISABLED';
        } else {
            $url = trim($post->getString('destination'));
            $custom = trim($post->getString('alias'));
            $message = 'INVALID';
            if (LinkRules::validUrl($url) && ($custom === '' || LinkRules::validAlias($custom))) {
                $message = 'TAKEN';
                for ($i = 0; $i < 3; $i++) {
                    $alias = $custom ?: bin2hex(random_bytes(4));
                    $row = (object) ['owner_id' => $owner, 'alias' => $alias,
                        'destination' => $url, 'created' => gmdate('Y-m-d H:i:s')];
                    try {
                        $db->insertObject(self::TABLE, $row);
                        $message = 'SAVED';
                        break;
                    } catch (\RuntimeException $error) {
                        if (!$db->setQuery('SELECT id FROM ' . self::TABLE
                            . ' WHERE alias = ' . $db->quote($alias))->loadResult()) {
                            throw new \RuntimeException(Text::_('JERROR_AN_ERROR_HAS_OCCURRED'), 500);
                        }
                        if ($custom !== '') {
                            break;
                        }
                    }
                }
            }
        }
        $this->setRedirect(Route::_('index.php?option=' . self::COMPONENT . '&view=links&Itemid='
            . $this->input->getInt('Itemid'), false), Text::_('COM_BREDCSHORTLINKS_' . $message),
            in_array($message, ['INVALID', 'TAKEN'], true) ? 'warning' : 'message');
    }
}

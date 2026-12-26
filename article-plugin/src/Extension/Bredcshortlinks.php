<?php
// SPDX-License-Identifier: GPL-2.0-or-later
namespace Bredc\Plugin\Content\Bredcshortlinks\Extension;

defined('_JEXEC') or die;
use Bredc\Component\Bredcshortlinks\Administrator\Policy;

use Bredc\Plugin\Content\Bredcshortlinks\ArticleLinks;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Event\Model\{PrepareFormEvent, BeforeSaveEvent, AfterSaveEvent, AfterDeleteEvent};
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;

final class Bredcshortlinks extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const COMPONENT = 'com_bredcshortlinks';
    private const FORMS = ['com_content.article', 'com_content.form'];
    private array $pending = [];

    public static function getSubscribedEvents(): array
    {
        return [
            // Append the tab after other content plugins prepare their fieldsets.
            'onContentPrepareForm' => ['prepareForm', -100],
            'onContentBeforeSave' => 'beforeSave',
            'onContentAfterSave' => 'afterSave',
            'onContentAfterDelete' => 'afterDelete',
            'onContentPrepare' => 'prepareText',
        ];
    }

    private function allowed(string $context): bool
    {
        $app = $this->getApplication();
        return in_array($context, self::FORMS, true)
            && ($app->isClient('site') || $app->isClient('administrator'))
            && ComponentHelper::isEnabled(self::COMPONENT)
            && $app->getIdentity()->id
            && $app->getIdentity()->authorise('core.create', self::COMPONENT);
    }

    public function prepareForm(PrepareFormEvent $event): void
    {
        $form = $event->getForm();
        if ($this->allowed($form->getName())) {
            $this->loadLanguage('plg_content_bredcshortlinks', JPATH_PLUGINS . '/content/bredcshortlinks');
            if (!$form->loadFile(JPATH_PLUGINS . '/content/bredcshortlinks/forms/article.xml', false)) {
                $this->warn('UNAVAILABLE');
            }
        }
    }

    private function warn(string $key): void
    {
        $this->loadLanguage('plg_content_bredcshortlinks', JPATH_PLUGINS . '/content/bredcshortlinks');
        $this->getApplication()->enqueueMessage(Text::_('PLG_CONTENT_BREDCSHORTLINKS_' . $key), 'warning');
    }

    public function beforeSave(BeforeSaveEvent $event): void
    {
        $key = spl_object_id($event->getItem());
        unset($this->pending[$key]);
        $data = $event->getData();
        if (!is_array($data) || (empty($data['bredc_attach']) && empty($data['bredc_new']) && empty($data['bredc_detect']) && empty($data['bredc_self']) && empty(array_filter((array) ($data['bredc_saved'] ?? []))))
            || !$this->allowed($event->getContext())) {
            return;
        }
        // Joomla's article controller has already authorised this save.
        $owner = (int) $this->getApplication()->getIdentity()->id;
        try {
            $service = new ArticleLinks($this->getDatabase());
            $rows = $data['bredc_new'] ?? [];
            if (!empty($data['bredc_detect'])) {
                $selected = json_decode((string) $data['bredc_detect'], true, 3);
                if (!is_array($selected) || !array_is_list($selected) || count($selected) > 20) {
                    throw new \InvalidArgumentException();
                }
                foreach ($selected as $destination) {
                    $rows[] = ['destination' => $destination];
                }
            }
            $attach = json_decode((string)(($data['bredc_attach'] ?? '') ?: '[]'),true,3);
            if (!is_array($attach) || !array_is_list($attach)
                || count($attach)+count($rows)+(int)!empty($data['bredc_self']) > Policy::limit()) {
                throw new \InvalidArgumentException();
            }
            foreach ($attach as $id) if (!is_int($id) || $id<1) throw new \InvalidArgumentException();
            $service->permitted($owner,$attach);
            $urls = $service->destinations($rows);
            $service->plan($event->getIsNew() ? 0 : (int) $event->getItem()->id, $owner, $urls);
            $this->pending[$key] = [
                $owner, $urls, !empty($data['bredc_self']),
                $event->getIsNew() ? [] : (array) ($data['bredc_saved'] ?? []),
                $attach, mb_substr(trim((string)($data['bredc_suggestion'] ?? '')),0,160),
            ];
        } catch (\Throwable $error) {
            // AdminModel catches this and supplies one complete save error to both editors.
            $this->loadLanguage('plg_content_bredcshortlinks', JPATH_PLUGINS . '/content/bredcshortlinks');
            $key = $error instanceof \InvalidArgumentException ? 'INVALID' : 'UNAVAILABLE';
            throw new \RuntimeException(Text::_('PLG_CONTENT_BREDCSHORTLINKS_' . $key), 0, $error);
        }
    }

    public function afterSave(AfterSaveEvent $event): void
    {
        $key = spl_object_id($event->getItem());
        if (!isset($this->pending[$key]) || !$this->allowed($event->getContext())) {
            return;
        }
        [$owner, $urls, $self, $remove, $attach, $title] = $this->pending[$key];
        unset($this->pending[$key]);
        $id = (int) $event->getItem()->id;
        if ($self) {
            $urls[Uri::root() . 'index.php?option=com_content&view=article&id=' . $id] ??= '';
        }
        try {
            (new ArticleLinks($this->getDatabase()))->save($id, $owner, $urls, $remove, $attach, $title);
        } catch (\Throwable) {
            $this->warn('FAILED');
        }
    }

    public function afterDelete(AfterDeleteEvent $event): void
    {
        if (in_array($event->getContext(), self::FORMS, true)) {
            (new ArticleLinks($this->getDatabase()))->detach((int) $event->getItem()->id);
        }
    }

    public function prepareText(ContentPrepareEvent $event): void
    {
        $item = $event->getItem();
        if (!$this->getApplication()->isClient('site')
            || !in_array($event->getContext(), ['com_content.article', 'com_content.category', 'com_content.featured'], true)
            || empty($item->id) || stripos($item->text ?? '', '{bredcshortlinks') === false
            || !ComponentHelper::isEnabled(self::COMPONENT)) {
            return;
        }
        $links = (new ArticleLinks($this->getDatabase()))->linked((int) $item->id);
        $item->text = ArticleLinks::render($item->text, $links, fn($alias) => ArticleLinks::shortUrl($this->getApplication(), $alias, (string) ($item->language ?? '')));
    }
}

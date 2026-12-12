<?php
namespace Bredc\Component\Bredcshortlinks\Site\Controller;

defined('_JEXEC') or die;

use Bredc\Component\Bredcshortlinks\Administrator\Dashboard;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

final class DisplayController extends BaseController
{
    use Dashboard;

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
        $this->app->setHeader('Cache-Control', 'private, no-store', true);
        if ($this->input->getCmd('view') === 'go') {
            $code = $this->input->get('code', '', 'raw');
            $url = is_string($code) ? $this->store()->resolve($code, $this->input->getMethod() === 'GET') : null;
            if ($url === null) {
                throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
            }
            $this->app->redirect($url, 302);
            return $this;
        }
        $this->dashboard();
        return $this;
    }
}

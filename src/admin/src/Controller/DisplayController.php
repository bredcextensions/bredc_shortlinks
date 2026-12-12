<?php
namespace Bredc\Component\Bredcshortlinks\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        ToolbarHelper::title('BREDC Shortlinks');
        if ($this->app->getIdentity()->authorise('core.admin', 'com_bredcshortlinks')) {
            ToolbarHelper::preferences('com_bredcshortlinks');
        }
        echo '<p>0.1.0 · Create a restricted My Shortlinks site menu item. Grant trusted groups Create and Edit Own in Options.</p>';
        return $this;
    }
}

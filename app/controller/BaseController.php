<?php
class Controller {
    protected $model;
    protected $view;

    public function __construct($model = null, $view = null) {
        $this->model = $model;
        $this->view = $view;
    }

    protected function render($template, $data = []) {
        $baseUrl = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $baseUrl = rtrim($baseUrl, '/');
        $layout = $data['layout'] ?? 'app';
        $data = array_merge([
            'base' => $baseUrl,
            'pageTitle' => 'Control Panel',
            'activeNav' => ''
        ], $data);
        extract($data);
        if (in_array($layout, ['app', 'webmail'])) {
            include __DIR__ . '/../view/layout/' . ($layout === 'webmail' ? 'webmail_header' : 'header') . '.php';
        }
        ob_start();
        include __DIR__ . '/../view/' . $template . '.php';
        $content = ob_get_clean();
        echo $content;
        if (in_array($layout, ['app', 'webmail'])) {
            include __DIR__ . '/../view/layout/' . ($layout === 'webmail' ? 'webmail_footer' : 'footer') . '.php';
        }
    }

    protected function redirect($url) {
        header("Location: $url");
        exit;
    }
}
?>
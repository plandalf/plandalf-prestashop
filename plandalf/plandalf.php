<?php

/**
 * @author Plandalf
 * @copyright 2026 Plandalf
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use PrestaShopBundle\Security\Admin\UserTokenManager;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/PlandalfElement.php';

class Plandalf extends Module
{
    public function __construct()
    {
        $this->name = 'plandalf';
        $this->version = '1.0.0';
        $this->author = 'Plandalf';
        $this->tab = 'front_office_features';
        $this->bootstrap = true;
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '8.2.0', 'max' => '9.99.99'];
        parent::__construct();
        $this->displayName = $this->l('Plandalf');
        $this->description = $this->l('Add Buy buttons, Checkouts and Deadline timers to your shop.');
    }

    public function install(): bool
    {
        return parent::install() && $this->registerHook(['displayHome', 'displayProductAdditionalInfo', 'displayFooterBefore', 'filterCmsContent', 'actionOutputHTMLBefore']);
    }

    public function uninstall(): bool
    {
        return parent::uninstall() && Configuration::deleteByName('PLANDALF_DATA');
    }

    private function shop(): Shop
    {
        if (!isset($this->context->shop)) {
            throw new PrestaShopException('Select a shop.');
        }

        return $this->context->shop;
    }

    /** @return array{settings: array<string>, rows: array<string,array<string>>} */
    private function data(): array
    {
        $shop = $this->shop();
        $stored = Configuration::get('PLANDALF_DATA', null, $shop->id_shop_group, $shop->id);
        $data = is_string($stored) ? json_decode($stored, true) : null;
        $settings = PlandalfElement::DEFAULTS;
        $rows = [];
        if (is_array($data) && is_array($data['settings'] ?? null)) {
            $values = array_filter($data['settings'], 'is_string') + $settings;
            if (!PlandalfElement::error($values)) {
                $settings = $values;
            }
        }
        if (is_array($data) && is_array($data['rows'] ?? null)) {
            foreach ($data['rows'] as $id => $row) {
                if (is_string($id) && is_array($row)) {
                    $values = array_filter($row, 'is_string') + PlandalfElement::EMPTY_ROW;
                    if (!PlandalfElement::error($values)) {
                        $rows[$id] = $values;
                    }
                }
            }
        }

        return ['settings' => $settings, 'rows' => $rows];
    }

    private function placement(string $place, ?string $id = null): string
    {
        $product = Tools::getValue('id_product');
        $product = is_numeric($product) ? (string) (int) $product : '';
        $data = $this->data();
        $html = '';
        foreach ($data['rows'] as $key => $row) {
            if ($row['place'] === $place && ($id === null || $key === $id)
                && ($place !== 'product' || $row['product'] === '' || $row['product'] === $product)) {
                $html .= PlandalfElement::render($row, $data['settings']['mode']);
            }
        }

        return $html;
    }

    public function hookDisplayHome(): string
    {
        return $this->placement('home');
    }

    public function hookDisplayProductAdditionalInfo(): string
    {
        return ($this->context->controller->php_self ?? '') === 'product' && !Tools::getValue('quickview') ? $this->placement('product') : '';
    }

    public function hookDisplayFooterBefore(): string
    {
        return $this->placement('footer');
    }

    /**
     * @param array{object: array<string>} $params
     *
     * @return array{object: array<string>}
     */
    public function hookFilterCmsContent(array $params): array
    {
        // Match a whole paragraph only. Never expand a tag inside an attribute.
        if (isset($params['object']['content'])) {
            $params['object']['content'] = preg_replace_callback('~<p>\s*\[plandalf (p[a-f0-9]{12})\]\s*</p>~i', function ($match) {
                return $this->placement('cms', $match[1]);
            }, $params['object']['content']) ?? $params['object']['content'];
        }

        return $params;
    }

    /** @param array{html:string} $params */
    public function hookActionOutputHTMLBefore(array $params): void
    {
        $settings = $this->data()['settings'];
        $html = &$params['html'];
        $end = strripos($html, '</body>');
        if ($end === false || !PlandalfElement::validHost($settings['host'])
            || (!$settings['every'] && !preg_match('/<(button|div) [^>]*data-plandalf-(present|mount|promo)=/', $html))
            || preg_match('~<script\b[^>]*\bsrc\s*=\s*["\x27]https://[\w.-]+\.plandalf\.dev/js/plandalf-sdk\.js\b~i', $html)) {
            return;
        }
        $script = '<script async src="https://' . htmlspecialchars($settings['host'], ENT_QUOTES, 'UTF-8') . '/js/plandalf-sdk.js"></script>';
        $html = substr_replace($html, $script, $end, 0);
    }

    private function input(string $name): string
    {
        $value = Tools::getValue('pd_' . $name, '');

        return is_string($value) ? trim($value) : '';
    }

    /** @param string|bool $token */
    private function validToken($token): bool
    {
        // Symfony masks tokens per request. The form posts to the current tokenized URL.
        if (class_exists(UserTokenManager::class)) {
            $container = SymfonyContainer::getInstance();
            if ($container !== null) {
                $manager = $container->get(UserTokenManager::class);

                return $manager instanceof UserTokenManager && $manager->isTokenValid();
            }
        }

        return is_string($token) && $token !== '' && hash_equals($token, $this->input('token'));
    }

    public function getContent(): string
    {
        if (Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP) {
            return $this->displayWarning($this->l('Select one shop to configure Plandalf.'));
        }
        $data = $this->data();
        $settings = $data['settings'];
        $row = PlandalfElement::EMPTY_ROW;
        $id = '';
        $message = '';
        $action = $this->input('action');
        $shop = $this->shop();
        $token = Tools::getAdminTokenLite('AdminModules');
        if ($action !== '') {
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$this->getPermission('configure')
                || !$this->validToken($token) || $this->input('shop') !== (string) $shop->id) {
                return $this->displayError($this->l('Check your shop and permissions, then reopen Configure.'));
            }
            $id = $this->input('id');
            if (!in_array($action, ['settings', 'save', 'edit', 'toggle', 'delete'], true)
                || (($id !== '' || !in_array($action, ['settings', 'save'], true)) && !isset($data['rows'][$id]))) {
                return $this->displayError($this->l('Reopen Configure to see the current elements.'));
            }
            $error = '';
            if ($action === 'settings') {
                foreach (PlandalfElement::DEFAULTS as $key => $default) {
                    $settings[$key] = $this->input($key);
                }
                $error = PlandalfElement::error($settings);
                $data['settings'] = $settings;
            } elseif ($action === 'save') {
                foreach ($row as $key => $default) {
                    $row[$key] = $this->input($key);
                }
                $error = PlandalfElement::error($row);
                if (!$error) {
                    $row['slug'] = PlandalfElement::slug($row['slug']);
                    $row['timer'] = PlandalfElement::slug($row['timer']);
                    $row['enabled'] = $data['rows'][$id]['enabled'] ?? '1';
                    $data['rows'][$id ?: 'p' . bin2hex(random_bytes(6))] = $row;
                }
            } elseif ($action === 'edit') {
                $row = $data['rows'][$id];
            } elseif ($action === 'delete') {
                unset($data['rows'][$id]);
            } else {
                $data['rows'][$id]['enabled'] = $data['rows'][$id]['enabled'] ? '0' : '1';
            }
            if ($action !== 'edit' && !$error) {
                $json = json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP);
                if ($json === false || strlen($json) > 65535 || !Configuration::updateValue('PLANDALF_DATA', $json, false, $shop->id_shop_group, $shop->id)) {
                    $error = 'Could not save. Check the length of your entries and try again.';
                } else {
                    Tools::clearSmartyCache();
                    $message = $this->displayConfirmation($this->l('Saved.'));
                    $id = '';
                    $row = PlandalfElement::EMPTY_ROW;
                }
            }
            if ($error) {
                $message = $this->displayError($error);
                $data = $this->data();
            }
        }
        if (!isset($this->context->smarty)) {
            return '';
        }
        $this->context->smarty->assign([
            'pdSettings' => $settings, 'pdRows' => $data['rows'], 'pdRow' => $row, 'pdId' => $id,
            'pdToken' => $token, 'pdShop' => $shop->id, 'pdOptions' => PlandalfElement::OPTIONS,
        ]);

        $form = $this->display(__FILE__, 'views/templates/admin/configure.tpl');

        return $message . (is_string($form) ? $form : '');
    }
}

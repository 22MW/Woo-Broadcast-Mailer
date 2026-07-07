<?php

/**
 * Funciones relacionadas con productos y destinatarios
 *
 * @package WC_Product_Broadcast_Mailer
 */

namespace WC_Product_Broadcast_Mailer;

defined('ABSPATH') || exit;

/**
 * Renderiza el selector de productos
 *
 * @return void
 */
function render_product_selector()
{
    $products = get_products_for_selector();

    echo '<select id="pbm_product_id" name="pbm_product_id">';
    echo '<option value="">' . esc_html__('Selecciona un producto...', 'wc-pbm') . '</option>';

    foreach ($products as $product) {
        $lang_label = get_wpml_language_label($product->get_id());
        $label = $product->get_name() . ' (#' . $product->get_id() . ')' . $lang_label;
        printf(
            '<option value="%d">%s</option>',
            esc_attr($product->get_id()),
            esc_html($label)
        );
    }

    echo '</select>';
}

/**
 * Obtiene fuentes de destinatarios registradas.
 *
 * @return array
 */
function get_recipient_sources()
{
    $mailmint_available = is_mailmint_available();
    $mailmint_lists = $mailmint_available ? get_mailmint_lists_for_selector() : array();
    $mailpoet_available = is_mailpoet_available();
    $mailpoet_lists = $mailpoet_available ? get_mailpoet_lists_for_selector() : array();
    $acymailing_available = is_acymailing_available();
    $acymailing_lists = $acymailing_available ? get_acymailing_lists_for_selector() : array();
    $fluentcrm_available = is_fluentcrm_available();
    $fluentcrm_lists = $fluentcrm_available ? get_fluentcrm_lists_for_selector() : array();
    $fluentcrm_tags = $fluentcrm_available ? get_fluentcrm_tags_for_selector() : array();
    $newsletter_available = is_newsletter_available();
    $newsletter_lists = $newsletter_available ? get_newsletter_lists_for_selector() : array();
    $broadcast_lists = get_broadcast_lists();

    $sources = array(
        'product' => array(
            'label' => __('Producto Woo', 'wc-pbm'),
            'enabled' => true,
        ),
        'role' => array(
            'label' => __('Rol WP', 'wc-pbm'),
            'enabled' => true,
        ),
        'mailmint' => array(
            'label' => __('Mail Mint', 'wc-pbm'),
            'enabled' => $mailmint_available && ! empty($mailmint_lists),
        ),
        'mailpoet' => array(
            'label' => __('MailPoet', 'wc-pbm'),
            'enabled' => $mailpoet_available && ! empty($mailpoet_lists),
        ),
        'acymailing' => array(
            'label' => __('AcyMailing', 'wc-pbm'),
            'enabled' => $acymailing_available && ! empty($acymailing_lists),
        ),
        'fluentcrm_list' => array(
            'label' => __('FluentCRM', 'wc-pbm'),
            'enabled' => $fluentcrm_available && ! empty($fluentcrm_lists),
        ),
        'fluentcrm_tag' => array(
            'label' => __('Tag FluentCRM', 'wc-pbm'),
            'enabled' => $fluentcrm_available && ! empty($fluentcrm_tags),
        ),
        'newsletter' => array(
            'label' => __('Newsletter', 'wc-pbm'),
            'enabled' => $newsletter_available && ! empty($newsletter_lists),
        ),
        'broadcast_list' => array(
            'label' => __('Broadcast List', 'wc-pbm'),
            'enabled' => ! empty($broadcast_lists),
        ),
    );

    return apply_filters('pbm_recipient_sources', $sources);
}

/**
 * Obtiene instancia de API pública MailPoet.
 *
 * @return object|null
 */
function get_mailpoet_api()
{
    if (! class_exists('\\MailPoet\\API\\API')) {
        return null;
    }

    try {
        return \MailPoet\API\API::MP('v1');
    } catch (\Throwable $e) {
        return null;
    }
}

/**
 * Comprueba si MailPoet está disponible.
 *
 * @return bool
 */
function is_mailpoet_available()
{
    return null !== get_mailpoet_api();
}

/**
 * Obtiene listas de MailPoet para selector.
 *
 * @return array
 */
function get_mailpoet_lists_for_selector()
{
    $api = get_mailpoet_api();
    if (! $api || ! method_exists($api, 'getLists')) {
        return array();
    }

    try {
        $lists = $api->getLists();
    } catch (\Throwable $e) {
        return array();
    }

    $result = array();
    $seen_ids = array();
    foreach ((array) $lists as $list) {
        $id = absint(get_mailpoet_item_value($list, 'id'));
        $name = sanitize_text_field((string) get_mailpoet_item_value($list, 'name'));
        if ($id < 1 || '' === $name) {
            continue;
        }

        $result[] = array(
            'id'   => $id,
            'name' => $name,
        );
        $seen_ids[$id] = true;
    }

    foreach (get_mailpoet_default_segments_for_selector() as $segment) {
        $id = absint($segment['id'] ?? 0);
        if ($id < 1 || isset($seen_ids[$id])) {
            continue;
        }

        $result[] = $segment;
        $seen_ids[$id] = true;
    }

    return $result;
}

/**
 * Descubre segmentos internos activos de MailPoet ocultos en getLists().
 *
 * @return array
 */
function get_mailpoet_default_segments_for_selector()
{
    global $wpdb;

    $segments_table = $wpdb->prefix . 'mailpoet_segments';
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $segments_table));
    if (! $exists) {
        return array();
    }

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, name, type
             FROM {$segments_table}
             WHERE type IN (%s, %s)
               AND deleted_at IS NULL
             ORDER BY id ASC",
            'wp_users',
            'woocommerce_users'
        ),
        ARRAY_A
    );

    if (! is_array($rows)) {
        return array();
    }

    $segments = array();
    foreach ($rows as $row) {
        $id = absint($row['id'] ?? 0);
        $name = sanitize_text_field((string) ($row['name'] ?? ''));
        $type = sanitize_key((string) ($row['type'] ?? ''));
        if ($id < 1 || '' === $name) {
            continue;
        }

        $segments[] = array(
            'id'   => $id,
            'name' => get_mailpoet_default_segment_label($name, $type),
            'type' => $type,
        );
    }

    return $segments;
}

/**
 * Etiqueta segmentos predeterminados/globales de MailPoet.
 *
 * @param string $name Nombre base.
 * @param string $type Tipo de segmento.
 * @return string
 */
function get_mailpoet_default_segment_label($name, $type)
{
    if ('wp_users' === $type) {
        return sprintf(
            /* translators: %s: segment name. */
            __('%s (predeterminada/global WordPress)', 'wc-pbm'),
            $name
        );
    }

    if ('woocommerce_users' === $type) {
        return sprintf(
            /* translators: %s: segment name. */
            __('%s (predeterminada/global WooCommerce)', 'wc-pbm'),
            $name
        );
    }

    return $name;
}

/**
 * Extrae un valor de array/objeto MailPoet.
 *
 * @param mixed  $item Datos.
 * @param string $key  Clave.
 * @return mixed
 */
function get_mailpoet_item_value($item, $key)
{
    if (is_array($item) && isset($item[$key])) {
        return $item[$key];
    }

    if (is_object($item) && isset($item->{$key})) {
        return $item->{$key};
    }

    return '';
}

/**
 * Comprueba si el plugin Newsletter (Stefano Lissa) está disponible.
 *
 * @return bool
 */
function is_newsletter_available()
{
    global $wpdb;

    if (! class_exists('\\Newsletter') || ! defined('NEWSLETTER_USERS_TABLE')) {
        return false;
    }

    $table = NEWSLETTER_USERS_TABLE;
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));

    return (bool) $exists;
}

/**
 * Obtiene el número máximo de listas soportado por Newsletter.
 *
 * @return int
 */
function get_newsletter_list_max()
{
    return defined('NEWSLETTER_LIST_MAX') ? (int) NEWSLETTER_LIST_MAX : 40;
}

/**
 * Obtiene listas de Newsletter para selector.
 *
 * @return array
 */
function get_newsletter_lists_for_selector()
{
    if (! is_newsletter_available()) {
        return array();
    }

    try {
        $lists = \Newsletter::instance()->get_lists();
    } catch (\Throwable $e) {
        return array();
    }

    if (! is_array($lists)) {
        return array();
    }

    $result = array();
    foreach ($lists as $list) {
        if (! is_object($list)) {
            continue;
        }

        $id = absint($list->id ?? 0);
        $name = sanitize_text_field((string) ($list->name ?? ''));
        if ($id < 1 || $id > get_newsletter_list_max() || '' === $name) {
            continue;
        }

        $result[] = array(
            'id'   => $id,
            'name' => $name,
        );
    }

    return $result;
}

/**
 * Obtiene destinatarios confirmados desde una lista de Newsletter.
 *
 * @param int $list_id ID de lista (1-N).
 * @return array
 */
function get_recipients_from_newsletter_list($list_id)
{
    global $wpdb;

    $list_id = absint($list_id);
    if (! is_newsletter_available() || $list_id < 1 || $list_id > get_newsletter_list_max()) {
        return array();
    }

    $table = NEWSLETTER_USERS_TABLE;
    $column = 'list_' . $list_id; // Validado como entero 1-40, no es input crudo.

    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT email, name, surname
             FROM {$table}
             WHERE status = %s
               AND {$column} = 1
               AND email <> ''",
            'C'
        )
    );

    if (empty($results)) {
        return array();
    }

    $recipients = array();
    foreach ($results as $row) {
        $email = sanitize_email((string) $row->email);
        if (! is_email($email)) {
            continue;
        }

        $name = sanitize_text_field((string) $row->name);
        $surname = sanitize_text_field((string) $row->surname);
        $full_name = trim($name . ' ' . $surname);

        if (! isset($recipients[$email])) {
            $recipients[$email] = array(
                'email' => $email,
                'name'  => $full_name,
            );
        }
    }

    return $recipients;
}

/**
 * Obtiene conteo de suscriptores confirmados de una lista de Newsletter.
 *
 * @param int $list_id ID de lista.
 * @return int
 */
function get_newsletter_subscribers_count($list_id)
{
    global $wpdb;

    $list_id = absint($list_id);
    if (! is_newsletter_available() || $list_id < 1 || $list_id > get_newsletter_list_max()) {
        return 0;
    }

    $table = NEWSLETTER_USERS_TABLE;
    $column = 'list_' . $list_id;

    $count = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE status = %s AND {$column} = 1 AND email <> ''",
            'C'
        )
    );

    return absint($count);
}

/**
 * Obtiene instancia de clase de listas AcyMailing.
 *
 * @return object|null
 */
function get_acymailing_list_class()
{
    if (! class_exists('\\AcyMailing\\Classes\\ListClass')) {
        $init_file = WP_PLUGIN_DIR . '/acymailing/back/Core/init.php';
        if (file_exists($init_file)) {
            include_once $init_file;
        }
    }

    if (! class_exists('\\AcyMailing\\Classes\\ListClass')) {
        return null;
    }

    try {
        return new \AcyMailing\Classes\ListClass();
    } catch (\Throwable $e) {
        return null;
    }
}

/**
 * Comprueba si AcyMailing está disponible.
 *
 * @return bool
 */
function is_acymailing_available()
{
    return null !== get_acymailing_list_class();
}

/**
 * Obtiene listas activas de AcyMailing para selector.
 *
 * @return array
 */
function get_acymailing_lists_for_selector()
{
    $list_class = get_acymailing_list_class();
    if (! $list_class || ! method_exists($list_class, 'getListsWithIdNameCount')) {
        return array();
    }

    try {
        $lists_response = $list_class->getListsWithIdNameCount(array(
            'ordering'     => 'name',
            'search'       => '',
            'listsPerPage' => 100,
            'offset'       => 0,
            'already'      => array(),
        ));
        $lists = is_array($lists_response['lists'] ?? null) ? $lists_response['lists'] : array();
    } catch (\Throwable $e) {
        return array();
    }

    $result = array();
    foreach ((array) $lists as $list) {
        $id = absint(get_acymailing_item_value($list, 'id'));
        $name = sanitize_text_field((string) get_acymailing_item_value($list, 'name'));
        $active = is_acymailing_item_active($list);
        if ($id < 1 || '' === $name || ! $active) {
            continue;
        }

        $result[] = array(
            'id'   => $id,
            'name' => $name,
        );
    }

    return $result;
}

/**
 * Extrae un valor de array/objeto AcyMailing.
 *
 * @param mixed  $item Datos.
 * @param string $key  Clave.
 * @return mixed
 */
function is_fluentcrm_available()
{
    return function_exists('FluentCrmApi')
        && class_exists('\\FluentCrm\\App\\Models\\Lists')
        && class_exists('\\FluentCrm\\App\\Models\\Tag')
        && class_exists('\\FluentCrm\\App\\Models\\Subscriber');
}

function get_fluentcrm_lists_for_selector()
{
    if (! is_fluentcrm_available()) {
        return array();
    }

    try {
        $lists = \FluentCrm\App\Models\Lists::orderBy('title', 'ASC')->get();
    } catch (\Throwable $e) {
        return array();
    }

    return format_fluentcrm_terms_for_selector($lists);
}

function get_fluentcrm_tags_for_selector()
{
    if (! is_fluentcrm_available()) {
        return array();
    }

    try {
        $tags = \FluentCrm\App\Models\Tag::orderBy('title', 'ASC')->get();
    } catch (\Throwable $e) {
        return array();
    }

    return format_fluentcrm_terms_for_selector($tags);
}

function format_fluentcrm_terms_for_selector($terms)
{
    if (is_object($terms) && method_exists($terms, 'toArray')) {
        $terms = $terms->toArray();
    } elseif (is_object($terms) && method_exists($terms, 'all')) {
        $terms = $terms->all();
    }

    $result = array();
    foreach ((array) $terms as $term) {
        $id = absint(get_fluentcrm_item_value($term, 'id'));
        $title = sanitize_text_field((string) get_fluentcrm_item_value($term, 'title'));
        if ($id < 1 || '' === $title) {
            continue;
        }

        $result[] = array(
            'id' => $id,
            'name' => $title,
        );
    }

    return $result;
}

function get_fluentcrm_item_value($item, $key)
{
    if (is_array($item) && array_key_exists($key, $item)) {
        return $item[$key];
    }

    if (is_object($item)) {
        if (isset($item->{$key})) {
            return $item->{$key};
        }

        if (method_exists($item, 'getAttribute')) {
            $value = $item->getAttribute($key);
            if (null !== $value) {
                return $value;
            }
        }

        if (method_exists($item, 'toArray')) {
            $array = $item->toArray();
            if (is_array($array) && array_key_exists($key, $array)) {
                return $array[$key];
            }
        }
    }

    return '';
}

function get_acymailing_item_value($item, $key)
{
    if (is_array($item) && isset($item[$key])) {
        return $item[$key];
    }

    if (is_object($item) && isset($item->{$key})) {
        return $item->{$key};
    }

    return '';
}

/**
 * Determina si un registro AcyMailing está activo cuando expone estado.
 *
 * @param mixed $item Registro.
 * @return bool
 */
function is_acymailing_item_active($item)
{
    foreach (array('active', 'enabled', 'published', 'status') as $key) {
        $value = get_acymailing_item_value($item, $key);
        if ('' !== $value && null !== $value) {
            return 1 === absint($value);
        }
    }

    return true;
}

/**
 * Comprueba si Mail Mint está disponible.
 *
 * @return bool
 */
function is_mailmint_available()
{
    global $wpdb;

    $required_tables = array(
        $wpdb->prefix . 'mint_contacts',
        $wpdb->prefix . 'mint_contact_groups',
        $wpdb->prefix . 'mint_contact_group_relationship',
    );

    foreach ($required_tables as $table_name) {
        $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name));
        if (! $exists) {
            return false;
        }
    }

    return true;
}

/**
 * Renderiza selector de listas de Mail Mint.
 *
 * @return void
 */
function render_mailmint_list_selector()
{
    if (! is_mailmint_available()) {
        echo '<select id="pbm_mailmint_list" name="pbm_mailmint_list" disabled>';
        echo '<option value="">' . esc_html__('Mail Mint no disponible', 'wc-pbm') . '</option>';
        echo '</select>';
        return;
    }

    $lists = get_mailmint_lists_for_selector();

    echo '<select id="pbm_mailmint_list" name="pbm_mailmint_list">';
    echo '<option value="">' . esc_html__('Selecciona una lista...', 'wc-pbm') . '</option>';

    foreach ($lists as $list) {
        printf(
            '<option value="%d">%s</option>',
            absint($list['id']),
            esc_html($list['title'] . ' (#' . $list['id'] . ')')
        );
    }

    echo '</select>';
}

/**
 * Obtiene listas de Mail Mint para selector.
 *
 * @return array
 */
function get_mailmint_lists_for_selector()
{
    global $wpdb;

    $groups_table = $wpdb->prefix . 'mint_contact_groups';
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $groups_table));
    if (! $exists) {
        return array();
    }

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, title
             FROM {$groups_table}
             WHERE type = %s
             ORDER BY title ASC",
            'lists'
        ),
        ARRAY_A
    );

    return is_array($rows) ? $rows : array();
}

/**
 * Obtiene compradores únicos de un producto (incluyendo variaciones y suscripciones)
 *
 * @param int $product_id ID del producto.
 * @return array Array asociativo con email como clave y datos del cliente como valor.
 */
function get_product_purchasers($product_id)
{
    $purchasers = array();

    // 1. Obtener pedidos del producto y sus variaciones
    $order_recipients = get_recipients_from_orders($product_id);
    $purchasers = array_merge($purchasers, $order_recipients);

    // 2. Obtener suscriptores activos (si WooCommerce Subscriptions está activo)
    if (class_exists('WC_Subscriptions_Product')) {
        $subscription_recipients = get_recipients_from_subscriptions($product_id);
        $purchasers = array_merge($purchasers, $subscription_recipients);
    }

    return $purchasers;
}

/**
 * Obtiene destinatarios desde pedidos completados/procesados
 * Método compatible con HPOS: itera sobre pedidos y verifica items
 *
 * @param int $product_id ID del producto.
 * @return array Array asociativo [email => datos].
 */
function get_recipients_from_orders($product_id)
{
    $recipients = array();
    $product    = wc_get_product($product_id);

    if (! $product) {
        return $recipients;
    }

    $product_ids = get_product_and_variation_ids($product);
    $target_lang = get_wpml_language_code($product_id);

    if (is_hpos_enabled()) {
        $lookup_recipients = get_recipients_from_order_lookup($product_ids, $target_lang);
        if (! empty($lookup_recipients)) {
            return $lookup_recipients;
        }
    }

    // Obtener pedidos por páginas para evitar consumo excesivo de memoria
    $page = 1;
    $limit = 200;
    do {
        $orders = wc_get_orders(array(
            'limit'   => $limit,
            'page'    => $page,
            'status'  => array('completed', 'processing', 'on-hold'),
            'orderby' => 'date',
            'order'   => 'DESC',
            'suppress_filters' => true,
        ));

        foreach ($orders as $order) {
            if (order_contains_product($order, $product_ids) && order_matches_language($order, $target_lang)) {
                $email = extract_email_from_order($order);

                if ($email && ! isset($recipients[$email])) {
                    $recipients[$email] = array(
                        'name'  => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
                        'email' => $email,
                    );
                }
            }
        }

        $page++;
    } while (count($orders) === $limit);

    return $recipients;
}

/**
 * Comprueba si HPOS está activo
 *
 * @return bool
 */
function is_hpos_enabled()
{
    if (class_exists('\\Automattic\\WooCommerce\\Utilities\\OrderUtil')) {
        return (bool) \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
    }

    return false;
}

/**
 * Obtiene destinatarios desde la tabla de lookup (HPOS)
 *
 * @param array $product_ids IDs del producto y variaciones.
 * @return array
 */
function get_recipients_from_order_lookup($product_ids, $target_lang = '')
{
    $recipients = array();
    $order_ids = get_order_ids_from_lookup($product_ids);
    if (empty($order_ids)) {
        return $recipients;
    }

    $orders = wc_get_orders(array(
        'include' => $order_ids,
        'limit'   => -1,
        'orderby' => 'date',
        'order'   => 'DESC',
        'suppress_filters' => true,
    ));

    foreach ($orders as $order) {
        if (! order_matches_language($order, $target_lang)) {
            continue;
        }
        $email = extract_email_from_order($order);
        if ($email && ! isset($recipients[$email])) {
            $recipients[$email] = array(
                'name'  => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
                'email' => $email,
            );
        }
    }

    return $recipients;
}

/**
 * Obtiene IDs de pedidos desde la tabla de lookup
 *
 * @param array $product_ids IDs del producto y variaciones.
 * @return array
 */
function get_order_ids_from_lookup($product_ids)
{
    global $wpdb;

    $ids = array_values(array_filter(array_map('absint', (array) $product_ids)));
    if (empty($ids)) {
        return array();
    }

    $table = $wpdb->prefix . 'wc_order_product_lookup';
    $id_placeholders = implode(',', array_fill(0, count($ids), '%d'));
    $status = array('wc-completed', 'wc-processing', 'wc-on-hold');
    $status_placeholders = implode(',', array_fill(0, count($status), '%s'));

    $sql = "SELECT DISTINCT order_id
            FROM {$table}
            WHERE (product_id IN ({$id_placeholders}) OR variation_id IN ({$id_placeholders}))
              AND order_status IN ({$status_placeholders})";

    $query_args = array_merge($ids, $ids, $status);

    return array_map('absint', $wpdb->get_col($wpdb->prepare($sql, ...$query_args)));
}

/**
 * Verifica si un pedido contiene un producto específico
 *
 * @param \WC_Order $order       Objeto pedido.
 * @param array     $product_ids Array de IDs de producto a buscar.
 * @return bool True si contiene el producto.
 */
function order_contains_product($order, $product_ids)
{
    foreach ($order->get_items() as $item) {
        $item_product_id = $item->get_product_id();
        $item_variation_id = $item->get_variation_id();

        if (in_array($item_product_id, $product_ids, true)) {
            return true;
        }

        if ($item_variation_id && in_array($item_variation_id, $product_ids, true)) {
            return true;
        }
    }

    return false;
}

/**
 * Obtiene destinatarios desde suscripciones activas
 *
 * @param int $product_id ID del producto.
 * @return array Array asociativo [email => datos].
 */
function get_recipients_from_subscriptions($product_id)
{
    $recipients = array();

    if (! function_exists('wcs_get_subscriptions')) {
        return $recipients;
    }

    $product     = wc_get_product($product_id);
    $product_ids = get_product_and_variation_ids($product);

    // Obtener todas las suscripciones activas
    $subscriptions = wcs_get_subscriptions(array(
        'subscriptions_per_page' => -1,
        'subscription_status'    => array('active'),
    ));

    foreach ($subscriptions as $subscription) {
        if (order_contains_product($subscription, $product_ids)) {
            $email = extract_email_from_order($subscription);

            if ($email && ! isset($recipients[$email])) {
                $recipients[$email] = array(
                    'name'  => trim($subscription->get_billing_first_name() . ' ' . $subscription->get_billing_last_name()),
                    'email' => $email,
                );
            }
        }
    }

    return $recipients;
}

/**
 * Obtiene IDs del producto padre y todas sus variaciones
 *
 * @param \WC_Product $product Objeto producto.
 * @return array Array de IDs.
 */
function get_product_and_variation_ids($product)
{
    $ids = array($product->get_id());

    if ($product->is_type('variable')) {
        $ids = array_merge($ids, $product->get_children());
    }

    return $ids;
}

/**
 * Extrae el email de facturación de un pedido u orden
 *
 * @param \WC_Order|\WC_Subscription $order Objeto pedido o suscripción.
 * @return string Email o cadena vacía.
 */
function extract_email_from_order($order)
{
    $email = $order->get_billing_email();
    return is_email($email) ? sanitize_email($email) : '';
}

/**
 * Obtiene el conteo de pedidos para un producto
 *
 * @param int $product_id ID del producto.
 * @return int Número de pedidos.
 */
function get_orders_count_for_product($product_id)
{
    $product = wc_get_product($product_id);

    if (! $product) {
        return 0;
    }

    $product_ids = get_product_and_variation_ids($product);
    $target_lang = get_wpml_language_code($product_id);
    if (is_hpos_enabled()) {
        $ids = get_order_ids_from_lookup($product_ids);
        if (empty($ids)) {
            return 0;
        }
        $count = 0;
        $orders = wc_get_orders(array(
            'include' => $ids,
            'limit'   => -1,
            'suppress_filters' => true,
        ));
        foreach ($orders as $order) {
            if (order_matches_language($order, $target_lang)) {
                $count++;
            }
        }
        return $count;
    }

    $count = 0;

    $page = 1;
    $limit = 200;
    do {
        $orders = wc_get_orders(array(
            'limit'   => $limit,
            'page'    => $page,
            'status'  => array('completed', 'processing', 'on-hold'),
            'return'  => 'objects',
            'suppress_filters' => true,
        ));

        foreach ($orders as $order) {
            if (order_contains_product($order, $product_ids) && order_matches_language($order, $target_lang)) {
                $count++;
            }
        }

        $page++;
    } while (count($orders) === $limit);

    return $count;
}

/**
 * Obtiene el conteo de suscripciones activas para un producto
 *
 * @param int $product_id ID del producto.
 * @return int Número de suscripciones activas.
 */
function get_subscriptions_count_for_product($product_id)
{
    if (! function_exists('wcs_get_subscriptions')) {
        return 0;
    }

    $product     = wc_get_product($product_id);
    $product_ids = get_product_and_variation_ids($product);
    $count       = 0;

    $subscriptions = wcs_get_subscriptions(array(
        'subscriptions_per_page' => -1,
        'subscription_status'    => array('active'),
    ));

    foreach ($subscriptions as $subscription) {
        if (order_contains_product($subscription, $product_ids)) {
            $count++;
        }
    }

    return $count;
}

/**
 * Obtiene usuarios activos por rol de WordPress
 *
 * @param string $role Slug del rol.
 * @return array Array de usuarios con formato [email => [name, email]].
 */
function get_users_by_role($role)
{
    $users_query = new \WP_User_Query(array(
        'role'   => $role,
        'fields' => array('ID', 'user_email', 'display_name'),
    ));

    $users = $users_query->get_results();
    $recipients = array();

    foreach ($users as $user) {
        if (is_email($user->user_email)) {
            $recipients[$user->user_email] = array(
                'email' => $user->user_email,
                'name'  => $user->display_name,
            );
        }
    }

    return $recipients;
}

/**
 * Resuelve destinatarios según la fuente seleccionada.
 *
 * @param string $source Fuente (product|role|mailmint|mailpoet|broadcast_list).
 * @param array  $args   Parámetros de la fuente.
 * @return array
 */
function get_recipients_by_source($source, $args = array())
{
    if ('product' === $source) {
        return get_recipients_from_product(absint($args['product_id'] ?? 0));
    }

    if ('role' === $source) {
        return get_recipients_from_role(sanitize_text_field($args['role'] ?? ''));
    }

    if ('mailmint' === $source) {
        return get_recipients_from_mailmint_list(absint($args['mailmint_list_id'] ?? 0));
    }

    if ('mailpoet' === $source) {
        return get_recipients_from_mailpoet_list(absint($args['mailpoet_list_id'] ?? 0));
    }

    if ('acymailing' === $source) {
        return get_recipients_from_acymailing_list(absint($args['acymailing_list_id'] ?? 0));
    }

    if ('fluentcrm_list' === $source) {
        return get_recipients_from_fluentcrm_list(absint($args['fluentcrm_list_id'] ?? 0));
    }

    if ('fluentcrm_tag' === $source) {
        return get_recipients_from_fluentcrm_tag(absint($args['fluentcrm_tag_id'] ?? 0));
    }

    if ('newsletter' === $source) {
        return get_recipients_from_newsletter_list(absint($args['newsletter_list_id'] ?? 0));
    }

    if ('broadcast_list' === $source) {
        return get_recipients_from_broadcast_list(sanitize_text_field($args['broadcast_list_id'] ?? ''));
    }

    return array();
}

/**
 * Obtiene listas broadcast guardadas.
 *
 * @return array
 */
function get_broadcast_lists()
{
    $lists = get_option('pbm_broadcast_lists', array());
    return is_array($lists) ? $lists : array();
}

/**
 * Guarda todas las listas broadcast.
 *
 * @param array $lists Listas.
 * @return void
 */
function save_broadcast_lists($lists)
{
    update_option('pbm_broadcast_lists', is_array($lists) ? $lists : array(), false);
}

/**
 * Obtiene plantillas de mensaje guardadas.
 *
 * @return array
 */
function get_message_templates()
{
    $templates = get_option('pbm_message_templates', array());
    return is_array($templates) ? $templates : array();
}

/**
 * Guarda plantillas de mensaje.
 *
 * @param array $templates Plantillas.
 * @return void
 */
function save_message_templates($templates)
{
    update_option('pbm_message_templates', is_array($templates) ? $templates : array(), false);
}

/**
 * Obtiene una lista broadcast por ID.
 *
 * @param string $list_id ID de lista.
 * @return array|null
 */
function get_broadcast_list($list_id)
{
    $lists = get_broadcast_lists();
    return isset($lists[$list_id]) && is_array($lists[$list_id]) ? $lists[$list_id] : null;
}

/**
 * Resuelve destinatarios desde una Broadcast List.
 *
 * @param string $list_id ID de lista.
 * @return array
 */
function get_recipients_from_broadcast_list($list_id)
{
    $list = get_broadcast_list($list_id);
    if (! $list || empty($list['emails']) || ! is_array($list['emails'])) {
        return array();
    }

    $recipients = array();
    foreach ($list['emails'] as $email) {
        $email = strtolower(trim((string) $email));
        if (! is_email($email)) {
            continue;
        }

        $recipients[$email] = array(
            'name'  => '',
            'email' => $email,
        );
    }

    return $recipients;
}

/**
 * Obtiene destinatarios desde compras de producto.
 *
 * @param int $product_id ID del producto.
 * @return array
 */
function get_recipients_from_product($product_id)
{
    if (! $product_id) {
        return array();
    }

    return get_product_purchasers($product_id);
}

/**
 * Obtiene destinatarios desde un rol de WordPress.
 *
 * @param string $role Slug del rol.
 * @return array
 */
function get_recipients_from_role($role)
{
    if (! $role) {
        return array();
    }

    return get_users_by_role($role);
}

/**
 * Obtiene destinatarios desde una lista de Mail Mint.
 *
 * @param int $list_id ID de lista.
 * @return array
 */
function get_recipients_from_mailmint_list($list_id)
{
    global $wpdb;

    if (! $list_id) {
        return array();
    }

    $contacts_table = $wpdb->prefix . 'mint_contacts';
    $groups_table = $wpdb->prefix . 'mint_contact_groups';
    $pivot_table = $wpdb->prefix . 'mint_contact_group_relationship';

    $contacts_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $contacts_table));
    $groups_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $groups_table));
    $pivot_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $pivot_table));

    if (! $contacts_exists || ! $groups_exists || ! $pivot_exists) {
        return array();
    }

    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT DISTINCT c.email, c.first_name, c.last_name
             FROM {$contacts_table} c
             INNER JOIN {$pivot_table} r ON r.contact_id = c.id
             INNER JOIN {$groups_table} g ON g.id = r.group_id
             WHERE g.id = %d
               AND g.type = %s
               AND c.status = %s
               AND c.email <> ''",
            $list_id,
            'lists',
            'subscribed'
        )
    );

    if (empty($results)) {
        return array();
    }

    $recipients = array();
    foreach ($results as $row) {
        $email = sanitize_email((string) $row->email);
        if (! is_email($email)) {
            continue;
        }

        $first_name = sanitize_text_field((string) $row->first_name);
        $last_name = sanitize_text_field((string) $row->last_name);
        $full_name = trim($first_name . ' ' . $last_name);

        if (! isset($recipients[$email])) {
            $recipients[$email] = array(
                'email' => $email,
                'name'  => $full_name,
            );
        }
    }

    return $recipients;
}

/**
 * Obtiene destinatarios suscritos desde una lista de MailPoet.
 *
 * @param int $list_id ID de lista.
 * @return array
 */
function get_recipients_from_mailpoet_list($list_id)
{
    $api = get_mailpoet_api();
    if (! $api || ! $list_id || ! method_exists($api, 'getSubscribers')) {
        return array();
    }

    $recipients = array();
    $limit = 500;
    $offset = 0;

    do {
        try {
            $subscribers = $api->getSubscribers(
                array(
                    'listId' => $list_id,
                    'status' => 'subscribed',
                ),
                $limit,
                $offset
            );
        } catch (\Throwable $e) {
            return $recipients;
        }

        foreach ((array) $subscribers as $subscriber) {
            $email = sanitize_email((string) get_mailpoet_item_value($subscriber, 'email'));
            if (! is_email($email)) {
                continue;
            }

            $first_name = sanitize_text_field((string) get_mailpoet_item_value($subscriber, 'firstName'));
            $last_name = sanitize_text_field((string) get_mailpoet_item_value($subscriber, 'lastName'));
            if ('' === $first_name && '' === $last_name) {
                $first_name = sanitize_text_field((string) get_mailpoet_item_value($subscriber, 'first_name'));
                $last_name = sanitize_text_field((string) get_mailpoet_item_value($subscriber, 'last_name'));
            }

            if (! isset($recipients[$email])) {
                $recipients[$email] = array(
                    'email' => $email,
                    'name'  => trim($first_name . ' ' . $last_name),
                );
            }
        }

        $count = is_array($subscribers) ? count($subscribers) : 0;
        $offset += $limit;
    } while ($count === $limit);

    return $recipients;
}

/**
 * Obtiene conteo de suscriptores suscritos de MailPoet.
 *
 * @param int $list_id ID de lista.
 * @return int
 */
function get_mailpoet_subscribers_count($list_id)
{
    $api = get_mailpoet_api();
    if (! $api || ! $list_id || ! method_exists($api, 'getSubscribersCount')) {
        return 0;
    }

    try {
        return absint($api->getSubscribersCount(array(
            'listId' => $list_id,
            'status' => 'subscribed',
        )));
    } catch (\Throwable $e) {
        return 0;
    }
}

/**
 * Obtiene destinatarios suscritos desde una lista de AcyMailing.
 *
 * @param int $list_id ID de lista.
 * @return array
 */
function get_recipients_from_acymailing_list($list_id)
{
    $list_class = get_acymailing_list_class();
    if (! $list_class || ! $list_id || ! method_exists($list_class, 'getSubscribersForList')) {
        return array();
    }

    $recipients = array();
    $limit = 500;
    $offset = 0;

    do {
        $subscribers = get_acymailing_subscribers_page($list_class, $list_id, $offset, $limit);

        foreach ((array) $subscribers as $subscriber) {
            $email = sanitize_email((string) get_acymailing_item_value($subscriber, 'email'));
            if (! is_email($email) || ! is_acymailing_subscriber_deliverable($subscriber)) {
                continue;
            }

            $name = sanitize_text_field((string) get_acymailing_item_value($subscriber, 'name'));
            if ('' === $name) {
                $first_name = sanitize_text_field((string) get_acymailing_item_value($subscriber, 'firstname'));
                $last_name = sanitize_text_field((string) get_acymailing_item_value($subscriber, 'lastname'));
                $name = trim($first_name . ' ' . $last_name);
            }

            if (! isset($recipients[$email])) {
                $recipients[$email] = array(
                    'email' => $email,
                    'name'  => $name,
                );
            }
        }

        $count = is_array($subscribers) ? count($subscribers) : 0;
        $offset += $limit;
    } while ($count === $limit);

    return $recipients;
}

/**
 * Obtiene una página de suscriptores AcyMailing usando su API.
 *
 * @param object $list_class Clase de listas.
 * @param int    $list_id    ID de lista.
 * @param int    $offset     Offset.
 * @param int    $limit      Límite.
 * @return array
 */
function get_acymailing_subscribers_page($list_class, $list_id, $offset, $limit)
{
    try {
        $subscribers = $list_class->getSubscribersForList(array(
            'listIds' => array(absint($list_id)),
            'status'  => 1,
            'offset'  => absint($offset),
            'limit'   => absint($limit),
        ));
        return is_array($subscribers) ? $subscribers : array();
    } catch (\Throwable $e) {
        return array();
    }
}

/**
 * Comprueba estado activo/confirmado del suscriptor AcyMailing cuando está disponible.
 *
 * @param mixed $subscriber Suscriptor.
 * @return bool
 */
function is_acymailing_subscriber_deliverable($subscriber)
{
    foreach (array('active', 'enabled') as $key) {
        $value = get_acymailing_item_value($subscriber, $key);
        if ('' !== $value && null !== $value && 1 !== absint($value)) {
            return false;
        }
    }

    $confirmed = get_acymailing_item_value($subscriber, 'confirmed');
    if ('' !== $confirmed && null !== $confirmed && 1 !== absint($confirmed)) {
        return false;
    }

    return true;
}

/**
 * Obtiene conteo de suscriptores de AcyMailing.
 *
 * @param int $list_id ID de lista.
 * @return int
 */
function get_acymailing_subscribers_count($list_id)
{
    $list_class = get_acymailing_list_class();
    if (! $list_class || ! $list_id || ! method_exists($list_class, 'getSubscribersCount')) {
        return 0;
    }

    try {
        return absint($list_class->getSubscribersCount(array($list_id)));
    } catch (\Throwable $e) {
        return 0;
    }
}

function get_recipients_from_fluentcrm_list($list_id)
{
    return get_recipients_from_fluentcrm_term('lists', $list_id);
}

function get_recipients_from_fluentcrm_tag($tag_id)
{
    return get_recipients_from_fluentcrm_term('tags', $tag_id);
}

function get_recipients_from_fluentcrm_term($type, $term_id)
{
    if (! is_fluentcrm_available() || ! $term_id) {
        return array();
    }

    try {
        $query_args = array(
            'with' => array(),
            'statuses' => array('subscribed'),
            'limit' => false,
            'offset' => false,
        );

        if ('tags' === $type) {
            $query_args['tags'] = array(absint($term_id));
        } else {
            $query_args['lists'] = array(absint($term_id));
        }

        $subscribers = FluentCrmApi('contacts')->query($query_args)->get();
    } catch (\Throwable $e) {
        return array();
    }

    if (is_object($subscribers) && method_exists($subscribers, 'toArray')) {
        $subscribers = $subscribers->toArray();
    } elseif (is_object($subscribers) && method_exists($subscribers, 'all')) {
        $subscribers = $subscribers->all();
    }

    $recipients = array();
    foreach ((array) $subscribers as $subscriber) {
        $email = sanitize_email((string) get_fluentcrm_item_value($subscriber, 'email'));
        if (! is_email($email) || 'subscribed' !== (string) get_fluentcrm_item_value($subscriber, 'status')) {
            continue;
        }

        $first_name = sanitize_text_field((string) get_fluentcrm_item_value($subscriber, 'first_name'));
        $last_name = sanitize_text_field((string) get_fluentcrm_item_value($subscriber, 'last_name'));

        if (! isset($recipients[$email])) {
            $recipients[$email] = array(
                'email' => $email,
                'name' => trim($first_name . ' ' . $last_name),
            );
        }
    }

    return $recipients;
}

function get_fluentcrm_term_subscribers_count($type, $term_id)
{
    if (! is_fluentcrm_available() || ! $term_id) {
        return 0;
    }

    try {
        if ('tags' === $type) {
            $term = \FluentCrm\App\Models\Tag::find(absint($term_id));
        } else {
            $term = \FluentCrm\App\Models\Lists::find(absint($term_id));
        }

        return $term && method_exists($term, 'countByStatus') ? absint($term->countByStatus('subscribed')) : 0;
    } catch (\Throwable $e) {
        return 0;
    }
}

/**
 * Obtiene productos en todos los idiomas si WPML está activo
 *
 * @return array
 */
function get_products_for_selector()
{
    $args = get_products_query_args();
    $languages = get_wpml_active_languages();
    if (empty($languages)) {
        return wc_get_products($args);
    }

    $current = get_wpml_current_language();
    if ($current && $current !== 'all') {
        return get_products_for_language($args, $current);
    }

    return get_products_all_languages_grouped($args, $languages);
}

/**
 * Obtiene args base para productos
 *
 * @return array
 */
function get_products_query_args()
{
    return array(
        'limit'   => -1,
        'status'  => 'publish',
        'orderby' => 'name',
        'order'   => 'ASC',
        'return'  => 'objects',
    );
}

/**
 * Obtiene productos para un idioma
 *
 * @param array  $args Args base.
 * @param string $code Código de idioma.
 * @return array
 */
function get_products_for_language($args, $code)
{
    $lang_args = $args;
    $lang_args['lang'] = $code;
    $lang_args['suppress_filters'] = false;
    return wc_get_products($lang_args);
}

/**
 * Obtiene productos agrupados por idioma (WPML)
 *
 * @param array $args Args base.
 * @param array $languages Idiomas activos.
 * @return array
 */
function get_products_all_languages_grouped($args, $languages)
{
    $all = array();
    foreach ($languages as $code) {
        $all = array_merge($all, get_products_for_language($args, $code));
    }

    return group_products_by_trid($all);
}

/**
 * Agrupa productos por TRID y mantiene uno por grupo
 *
 * @param array $products Productos.
 * @return array
 */
function group_products_by_trid($products)
{
    $default = get_wpml_default_language();
    $grouped = array();
    $fallback = array();

    foreach ($products as $product) {
        $id = $product->get_id();
        $trid = get_wpml_trid($id);
        if (! $trid) {
            $fallback[$id] = $product;
            continue;
        }
        if (! isset($grouped[$trid]) || is_default_language_product($id, $default)) {
            $grouped[$trid] = $product;
        }
    }

    return array_values($grouped + $fallback);
}

/**
 * Obtiene idiomas activos desde WPML
 *
 * @return array
 */
function get_wpml_active_languages()
{
    $languages = apply_filters('wpml_active_languages', null, array('skip_missing' => 0));
    if (empty($languages) || ! is_array($languages)) {
        return array();
    }

    $codes = array();
    foreach ($languages as $lang) {
        if (! empty($lang['code'])) {
            $codes[] = $lang['code'];
        }
    }

    return array_values(array_unique($codes));
}

/**
 * Obtiene el idioma actual de WPML
 *
 * @return string
 */
function get_wpml_current_language()
{
    $code = apply_filters('wpml_current_language', null);
    return is_string($code) ? $code : '';
}

/**
 * Obtiene el idioma por defecto de WPML
 *
 * @return string
 */
function get_wpml_default_language()
{
    $code = apply_filters('wpml_default_language', null);
    return is_string($code) ? $code : '';
}

/**
 * Devuelve etiqueta de idioma para WPML
 *
 * @param int $post_id ID del post.
 * @return string
 */
function get_wpml_language_label($post_id)
{
    $code = get_wpml_language_code($post_id);
    if ($code === '') {
        return '';
    }

    return ' [' . strtoupper($code) . ']';
}

/**
 * Obtiene el código de idioma de un post
 *
 * @param int $post_id ID del post.
 * @return string
 */
function get_wpml_language_code($post_id)
{
    $details = apply_filters('wpml_post_language_details', null, $post_id);
    if (empty($details['language_code'])) {
        return '';
    }

    return (string) $details['language_code'];
}

/**
 * Verifica si un pedido coincide con un idioma objetivo (WPML)
 *
 * @param \WC_Order $order Objeto pedido.
 * @param string    $target_lang Código de idioma.
 * @return bool
 */
function order_matches_language($order, $target_lang)
{
    if ($target_lang === '') {
        return true;
    }

    $order_lang = (string) $order->get_meta('wpml_language', true);
    if ($order_lang === '') {
        return true;
    }

    return $order_lang === $target_lang;
}

/**
 * Obtiene TRID de WPML
 *
 * @param int $post_id ID del post.
 * @return int
 */
function get_wpml_trid($post_id)
{
    $trid = apply_filters('wpml_element_trid', null, $post_id, 'post_product');
    return $trid ? (int) $trid : 0;
}

/**
 * Verifica si el producto es del idioma por defecto
 *
 * @param int    $post_id ID del post.
 * @param string $default Código por defecto.
 * @return bool
 */
function is_default_language_product($post_id, $default)
{
    if ($default === '') {
        return false;
    }

    return get_wpml_language_code($post_id) === $default;
}

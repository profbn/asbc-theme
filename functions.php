<?php
/**
 * Configurações Principais e Funções do Tema ASBC
 * 
 * @package asbc-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Impede acesso direto ao arquivo por segurança
}

/**
 * 1. Suporte a Recursos do Tema e Registros
 */
if ( ! function_exists( 'asbc_theme_setup' ) ) :
    function asbc_theme_setup() {
        // Título dinâmico na aba do navegador
        add_theme_support( 'title-tag' );

        // Suporte a Imagens Destacadas (Thumbnails)
        add_theme_support( 'post-thumbnails' );

        // Suporte a Logo Customizado via Painel
        add_theme_support( 'custom-logo', array(
            'height'      => 100,
            'width'       => 300,
            'flex-height' => true,
            'flex-width'  => true,
        ) );

        // Tags HTML5 válidas para formulários e buscas
        add_theme_support( 'html5', array(
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
        ) );

        // Registra os locais de menus
        register_nav_menus( array(
            'primary-menu' => __( 'Menu Principal', 'asbc-theme' ),
            'footer-menu'  => __( 'Menu Rodapé', 'asbc-theme' ),
        ) );
    }
endif;
add_action( 'after_setup_theme', 'asbc_theme_setup' );


/**
 * 2. Carregamento de Arquivos CSS e JavaScript (Enqueue)
 */
function asbc_enqueue_scripts() {
    $version = wp_get_theme()->get( 'Version' );
    $main_css = get_theme_file_path( 'assets/css/main.css' );
    $toggle_js = get_theme_file_path( 'assets/js/theme-toggle.js' );

    // O WordPress controla as dependências e evita duplicação do CSS.
    wp_enqueue_style( 'asbc-style', get_stylesheet_uri(), array(), $version );
    wp_enqueue_style(
        'asbc-main-style',
        get_theme_file_uri( 'assets/css/main.css' ),
        array( 'asbc-style' ),
        file_exists( $main_css ) ? (string) filemtime( $main_css ) : $version
    );

    wp_enqueue_script(
        'asbc-theme-toggle',
        get_theme_file_uri( 'assets/js/theme-toggle.js' ),
        array(),
        file_exists( $toggle_js ) ? (string) filemtime( $toggle_js ) : $version,
        true
    );

    if ( is_front_page() ) {
        // Dependência externa do player HLS; o JavaScript local oferece
        // mensagem amigável caso a biblioteca não fique disponível.
        wp_enqueue_script(
            'asbc-hls',
            'https://cdn.jsdelivr.net/npm/hls.js@1/dist/hls.min.js',
            array(),
            null,
            true
        );
        $player_js = get_theme_file_path( 'assets/js/live-player.js' );
        wp_enqueue_script(
            'asbc-live-player',
            get_theme_file_uri( 'assets/js/live-player.js' ),
            array( 'asbc-hls' ),
            file_exists( $player_js ) ? (string) filemtime( $player_js ) : $version,
            true
        );
    }
}
add_action( 'wp_enqueue_scripts', 'asbc_enqueue_scripts' );


/**
 * 3. Registra as Áreas de Widgets (Sidebar)
 */
function asbc_widgets_init() {
    register_sidebar( array(
        'name'          => __( 'Barra Lateral Principal', 'asbc-theme' ),
        'id'            => 'main-sidebar',
        'description'   => __( 'Widgets adicionados aqui aparecerão ao lado das notícias/posts.', 'asbc-theme' ),
        'before_widget' => '<div id="%1$s" class="widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ) );
}
add_action( 'widgets_init', 'asbc_widgets_init' );


/**
 * 4. Segurança e Limpeza do Cabeçalho WordPress
 */

// Desativa o XML-RPC para conter tentativas de força bruta
add_filter( 'xmlrpc_enabled', '__return_false' );

// Oculta a versão do WordPress
function asbc_remove_version() {
    return '';
}
add_filter( 'the_generator', 'asbc_remove_version' );

// Limpa metatags desnecessárias da tag <head>
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );



// Jogo snake
function asbc_enqueue_game_assets() {
    if (is_page_template('page-cobrinha.php')) {
        wp_enqueue_style(
            'snake-style', 
            get_template_directory_uri() . '/assets/css/snake.css', 
            array(), 
            '1.0.0'
        );
        
        wp_enqueue_script(
            'snake-script', 
            get_template_directory_uri() . '/assets/js/snake.js', 
            array(), 
            '1.0.0', 
            true // Carrega no footer
        );
    }
}
add_action('wp_enqueue_scripts', 'asbc_enqueue_game_assets');

/**
 * Transmissão ao vivo: URLs configuráveis em Aparência > Transmissão ASBC.
 *
 * Somente as URLs públicas de reprodução HLS devem ser cadastradas aqui.
 * Nunca coloque credenciais privadas de ingestão RTMP/SRT nas playlists.
 */
function asbc_stream_defaults() {
    return array(
        'primary' => 'https://asbc.bntv.com.br/8d385a50-c5f0-4ddd-8f33-e35e1febbece.m3u8',
        'backup'  => 'https://asbc.bntv.com.br/memfs/5986a150-9125-4035-9266-77e8fa3ef60b.m3u8',
    );
}

function asbc_stream_settings() {
    $stored = get_option( 'asbc_stream_settings', array() );
    if ( ! is_array( $stored ) ) {
        $stored = array();
    }
    return wp_parse_args( $stored, asbc_stream_defaults() );
}

function asbc_sanitize_stream_settings( $input ) {
    $current = asbc_stream_settings();
    $result  = array();
    if ( ! is_array( $input ) ) {
        return $current;
    }

    foreach ( array( 'primary', 'backup' ) as $key ) {
        $raw = isset( $input[ $key ] ) && is_string( $input[ $key ] )
            ? trim( $input[ $key ] ) : '';
        if ( '' === $raw ) {
            $result[ $key ] = '';
            continue;
        }
        $parts = wp_parse_url( $raw );
        $scheme = isset( $parts['scheme'] ) ? strtolower( $parts['scheme'] ) : '';
        if ( ! is_array( $parts ) || ! in_array( $scheme, array( 'http', 'https' ), true )
            || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
            add_settings_error(
                'asbc_stream_settings',
                'asbc_invalid_' . $key,
                __( 'Endereço de transmissão inválido. Use uma URL HTTP/HTTPS sem usuário e senha.', 'asbc-theme' ),
                'error'
            );
            $result[ $key ] = $current[ $key ];
            continue;
        }
        $result[ $key ] = esc_url_raw( $raw, array( 'http', 'https' ) );
    }

    return $result;
}

function asbc_register_stream_settings() {
    register_setting(
        'asbc_stream_group',
        'asbc_stream_settings',
        array(
            'type'              => 'array',
            'sanitize_callback' => 'asbc_sanitize_stream_settings',
            'default'           => asbc_stream_defaults(),
        )
    );

    add_settings_section(
        'asbc_stream_section',
        __( 'Fontes públicas HLS', 'asbc-theme' ),
        function () {
            echo '<p>' . esc_html__( 'Informe os endereços .m3u8 que os visitantes conseguem abrir pela internet. Use HTTPS se o site utiliza HTTPS.', 'asbc-theme' ) . '</p>';
        },
        'asbc-stream-settings'
    );

    add_settings_field(
        'asbc_stream_primary',
        __( 'Transmissão principal', 'asbc-theme' ),
        'asbc_stream_field',
        'asbc-stream-settings',
        'asbc_stream_section',
        array( 'key' => 'primary' )
    );

    add_settings_field(
        'asbc_stream_backup',
        __( 'Transmissão reserva', 'asbc-theme' ),
        'asbc_stream_field',
        'asbc-stream-settings',
        'asbc_stream_section',
        array( 'key' => 'backup' )
    );
}
add_action( 'admin_init', 'asbc_register_stream_settings' );

function asbc_stream_field( $args ) {
    $key      = $args['key'];
    $settings = asbc_stream_settings();
    $value    = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
    printf(
        '<input type="url" class="regular-text code" style="width:100%%;max-width:760px" name="asbc_stream_settings[%1$s]" id="asbc_stream_%1$s" value="%2$s" placeholder="https://cdn.exemplo.com/live/canal/master.m3u8" autocomplete="off" />',
        esc_attr( $key ),
        esc_attr( $value )
    );
    if ( 'backup' === $key ) {
        echo '<p class="description">' . esc_html__( 'Opcional: deixe vazio para desativar a troca automática de fonte.', 'asbc-theme' ) . '</p>';
    }
}

function asbc_stream_admin_menu() {
    add_theme_page(
        __( 'Transmissão ASBC', 'asbc-theme' ),
        __( 'Transmissão ASBC', 'asbc-theme' ),
        'manage_options',
        'asbc-stream-settings',
        'asbc_stream_settings_page'
    );
}
add_action( 'admin_menu', 'asbc_stream_admin_menu' );

function asbc_stream_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'TV ASBC — Transmissão ao vivo', 'asbc-theme' ); ?></h1>
        <p><?php esc_html_e( 'Estes links são de reprodução pública, não as entradas RTMP/SRT do servidor. Se usar o BNTV Play, configure o endereço público HTTPS do Gateway/CDN.', 'asbc-theme' ); ?></p>
        <?php settings_errors( 'asbc_stream_settings' ); ?>
        <form method="post" action="options.php">
            <?php settings_fields( 'asbc_stream_group' ); ?>
            <?php do_settings_sections( 'asbc-stream-settings' ); ?>
            <?php submit_button( __( 'Salvar transmissão', 'asbc-theme' ) ); ?>
        </form>
        <p><strong><?php esc_html_e( 'Dica:', 'asbc-theme' ); ?></strong>
            <?php esc_html_e( 'Depois de salvar, atualize a página inicial e abra o console do navegador (F12) se o vídeo ainda falhar. Links HTTP podem ser bloqueados em páginas HTTPS; o servidor HLS também precisa permitir CORS.', 'asbc-theme' ); ?>
        </p>
    </div>
    <?php
}

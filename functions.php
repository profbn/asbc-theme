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

/**
 * Validação para rascunho e publicação.
 * O teste de mídia acontece apenas no navegador do administrador,
 * sem que o WordPress busque URLs arbitrárias pelo servidor.
 */
function asbc_validate_stream_settings( $input ) {
    if ( ! is_array( $input ) ) {
        return new WP_Error( 'asbc_missing_input', __( 'Informe os endereços da transmissão.', 'asbc-theme' ) );
    }

    $result = array();
    foreach ( array( 'primary', 'backup' ) as $key ) {
        $raw = isset( $input[ $key ] ) && is_string( $input[ $key ] )
            ? trim( $input[ $key ] ) : '';

        if ( '' === $raw ) {
            $result[ $key ] = '';
            continue;
        }

        if ( strlen( $raw ) > 2048 || preg_match( '/[\x00-\x20\x7F]/', $raw ) ) {
            return new WP_Error( 'asbc_invalid_length', __( 'O endereço deve ter até 2048 caracteres, sem espaços nem caracteres de controle.', 'asbc-theme' ) );
        }

        $parts  = wp_parse_url( $raw );
        $scheme = is_array( $parts ) && isset( $parts['scheme'] )
            ? strtolower( $parts['scheme'] ) : '';

        if ( ! is_array( $parts )
            || ! in_array( $scheme, array( 'http', 'https' ), true )
            || empty( $parts['host'] )
            || isset( $parts['user'] )
            || isset( $parts['pass'] ) ) {
            return new WP_Error( 'asbc_invalid_url', __( 'Informe um endereço HTTP/HTTPS válido, sem usuário ou senha na URL.', 'asbc-theme' ) );
        }

        $result[ $key ] = esc_url_raw( $raw, array( 'http', 'https' ) );
    }
    return $result;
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

/**
 * O JavaScript da prévia só é carregado para quem pode administrar o tema
 * e apenas na página da transmissão.
 */
function asbc_stream_admin_assets( $hook ) {
    if ( 'appearance_page_asbc-stream-settings' !== $hook || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    wp_enqueue_script(
        'asbc-hls-admin',
        'https://cdn.jsdelivr.net/npm/hls.js@1/dist/hls.min.js',
        array(),
        null,
        true
    );

    $path = get_theme_file_path( 'assets/js/admin-hls-preview.js' );
    wp_enqueue_script(
        'asbc-hls-preview',
        get_theme_file_uri( 'assets/js/admin-hls-preview.js' ),
        array( 'asbc-hls-admin' ),
        file_exists( $path ) ? (string) filemtime( $path ) : wp_get_theme()->get( 'Version' ),
        true
    );
}
add_action( 'admin_enqueue_scripts', 'asbc_stream_admin_assets' );

/**
 * Salvar rascunho e publicar são operações independentes.
 * O link público só é alterado em "publicar".
 */
function asbc_stream_save_handler() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Acesso não autorizado.', 'asbc-theme' ), '', array( 'response' => 403 ) );
    }

    check_admin_referer( 'asbc_stream_save', 'asbc_stream_nonce' );

    $operation = isset( $_POST['asbc_stream_operation'] )
        ? sanitize_key( wp_unslash( $_POST['asbc_stream_operation'] ) ) : '';

    if ( ! in_array( $operation, array( 'draft', 'publish' ), true ) ) {
        wp_die( esc_html__( 'Operação inválida.', 'asbc-theme' ), '', array( 'response' => 400 ) );
    }

    $input = isset( $_POST['asbc_stream_settings'] )
        ? wp_unslash( $_POST['asbc_stream_settings'] ) : array();
    $settings = asbc_validate_stream_settings( $input );

    if ( is_wp_error( $settings ) ) {
        wp_die( esc_html( $settings->get_error_message() ), '', array( 'response' => 400 ) );
    }

    if ( 'publish' === $operation ) {
        if ( '' === $settings['primary'] ) {
            wp_die( esc_html__( 'Para publicar, informe pelo menos a transmissão principal.', 'asbc-theme' ), '', array( 'response' => 400 ) );
        }
        update_option( 'asbc_stream_settings', $settings, false );
        delete_option( 'asbc_stream_draft_settings' );
    } else {
        update_option( 'asbc_stream_draft_settings', $settings, false );
    }

    wp_safe_redirect(
        add_query_arg(
            array(
                'page'       => 'asbc-stream-settings',
                'asbc_saved' => $operation,
            ),
            admin_url( 'themes.php' )
        )
    );
    exit;
}
add_action( 'admin_post_asbc_stream_save', 'asbc_stream_save_handler' );

function asbc_stream_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $active = asbc_stream_settings();
    $draft  = get_option( 'asbc_stream_draft_settings', false );
    $values = is_array( $draft ) ? wp_parse_args( $draft, $active ) : $active;
    $notice = isset( $_GET['asbc_saved'] ) ? sanitize_key( wp_unslash( $_GET['asbc_saved'] ) ) : '';
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'TV ASBC — Testar HLS antes de publicar', 'asbc-theme' ); ?></h1>
        <p><?php esc_html_e( 'Teste os endereços no seu navegador. O link que está no ar não muda até você clicar em "Publicar transmissão".', 'asbc-theme' ); ?></p>
        <?php if ( 'draft' === $notice ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rascunho salvo. A transmissão pública não foi alterada.', 'asbc-theme' ); ?></p></div>
        <?php elseif ( 'publish' === $notice ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Endereços publicados. Atualize a página inicial para verificar.', 'asbc-theme' ); ?></p></div>
        <?php endif; ?>
        <div class="notice notice-info inline">
            <p><strong><?php esc_html_e( 'Atualmente no ar:', 'asbc-theme' ); ?></strong>
            <code><?php echo esc_html( $active['primary'] ); ?></code></p>
            <?php if ( ! empty( $active['backup'] ) ) : ?>
                <p><?php esc_html_e( 'Reserva atual:', 'asbc-theme' ); ?>
                    <code><?php echo esc_html( $active['backup'] ); ?></code></p>
            <?php endif; ?>
        </div>

        <?php if ( has_filter( 'asbc_stream_sources' ) ) : ?>
            <div class="notice notice-warning inline"><p>
                <?php esc_html_e( 'Atenção: um plugin está alterando os links do tema pelo filtro asbc_stream_sources. O link publicado nesta tela poderá não ser o que o visitante recebe. Revise a integração com o plugin ASBC.', 'asbc-theme' ); ?>
            </p></div>
        <?php endif; ?>

        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="asbc-stream-form" style="max-width:850px">
            <input type="hidden" name="action" value="asbc_stream_save">
            <?php wp_nonce_field( 'asbc_stream_save', 'asbc_stream_nonce' ); ?>

            <h2><?php esc_html_e( '1. Informe os links que deseja testar', 'asbc-theme' ); ?></h2>
            <table class="form-table" role="presentation">
                <tbody>
                <tr>
                    <th scope="row"><label for="asbc_stream_primary"><?php esc_html_e( 'Link principal HLS', 'asbc-theme' ); ?></label></th>
                    <td><input type="url" id="asbc_stream_primary" name="asbc_stream_settings[primary]"
                        value="<?php echo esc_attr( $values['primary'] ); ?>" class="large-text code"
                        placeholder="https://cdn.exemplo.com/live/asbc/master.m3u8"
                        maxlength="2048" autocomplete="off">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="asbc_stream_backup"><?php esc_html_e( 'Link reserva HLS', 'asbc-theme' ); ?></label></th>
                    <td><input type="url" id="asbc_stream_backup" name="asbc_stream_settings[backup]"
                        value="<?php echo esc_attr( $values['backup'] ); ?>" class="large-text code"
                        placeholder="https://cdn2.exemplo.com/live/asbc/master.m3u8"
                        maxlength="2048" autocomplete="off">
                        <p class="description"><?php esc_html_e( 'Opcional. Ambos os endereços devem ser playlists HLS acessíveis pelo público.', 'asbc-theme' ); ?></p>
                    </td>
                </tr>
                </tbody>
            </table>

            <h2><?php esc_html_e( '2. Prévia privada — nenhum link é publicado neste teste', 'asbc-theme' ); ?></h2>
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-bottom:12px">
                <label for="asbc-preview-source"><?php esc_html_e( 'Testar:', 'asbc-theme' ); ?></label>
                <select id="asbc-preview-source">
                    <option value="primary"><?php esc_html_e( 'Principal', 'asbc-theme' ); ?></option>
                    <option value="backup"><?php esc_html_e( 'Reserva', 'asbc-theme' ); ?></option>
                </select>
                <button type="button" id="asbc-preview-start" class="button button-secondary">
                    <?php esc_html_e( 'Testar HLS', 'asbc-theme' ); ?>
                </button>
                <button type="button" id="asbc-preview-stop" class="button">
                    <?php esc_html_e( 'Parar teste', 'asbc-theme' ); ?>
                </button>
            </div>
            <video id="asbc-preview-video" controls muted playsinline preload="none"
                style="width:100%;max-width:800px;aspect-ratio:16/9;background:#111;border-radius:8px"></video>
            <p id="asbc-preview-status" role="status" aria-live="polite">
                <?php esc_html_e( 'Clique em Testar HLS para verificar a reprodução, sem modificar o site.', 'asbc-theme' ); ?>
            </p>
            <p class="description"><?php esc_html_e( 'A prévia confirma reprodução somente neste navegador e neste momento. O servidor deve oferecer HTTPS, CORS, playlists e segmentos válidos.', 'asbc-theme' ); ?></p>

            <h2><?php esc_html_e( '3. Salve ou publique', 'asbc-theme' ); ?></h2>
            <p><?php esc_html_e( 'Salvar rascunho mantém a transmissão atual no ar. Publicar transmissão altera os links usados pelo tema.', 'asbc-theme' ); ?></p>
            <button type="submit" class="button button-secondary"
                name="asbc_stream_operation" value="draft">
                <?php esc_html_e( 'Salvar rascunho', 'asbc-theme' ); ?>
            </button>
            <button type="submit" class="button button-primary"
                name="asbc_stream_operation" value="publish" id="asbc-publish-stream">
                <?php esc_html_e( 'Publicar transmissão', 'asbc-theme' ); ?>
            </button>
        </form>
    </div>
    <?php
}

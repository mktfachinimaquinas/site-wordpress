<?php
/**
 * Aviso de recesso de fim de ano (pedido do cliente, 07/12/2026).
 *
 * Mostra um aviso sobre o recesso da Fachini Máquinas. Foi feito aqui, em
 * código, porque o Popup do Elementor Pro não abre neste servidor: o host
 * responde 406 nas chamadas REST que o Elementor usa para carregar o popup.
 *
 * Como funciona, para não atrapalhar o cache nem incomodar quem navega:
 * - O HTML sai sempre (escondido) enquanto estivermos dentro da janela de
 *   exibição; um script mostra uma vez por sessão do navegador.
 * - A janela termina sozinha em FACHINI_RECESSO_ATE. Como páginas em cache
 *   podem continuar com o HTML depois disso, o script também confere a data
 *   (data-ate) e não mostra nada quando o prazo passou.
 *
 * Para mudar as datas ou o texto no ano que vem: edite FACHINI_RECESSO_ATE e o
 * parágrafo abaixo. Para desligar antes da hora, é só pôr uma data passada em
 * FACHINI_RECESSO_ATE e limpar o cache.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Mostra o aviso até esta data e hora (fuso do site). Depois, some sozinho.
// Férias coletivas: 18/12/2026 a 03/01/2027; retorno em 04/01/2027. O aviso
// deve sumir quando a equipe volta, por isso o limite é 04/01/2027 00:00.
define( 'FACHINI_RECESSO_ATE', '2027-01-04 00:00' );

/**
 * Página aberta dentro do editor do Elementor: sem aviso.
 */
function fachini_recesso_no_editor() {
	return isset( $_GET['elementor-preview'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * Momento limite como timestamp, no fuso do site. 0 se a data for inválida.
 */
function fachini_recesso_timestamp() {
	try {
		$ate = new DateTimeImmutable( FACHINI_RECESSO_ATE, wp_timezone() );
	} catch ( Exception $e ) {
		return 0;
	}
	return $ate->getTimestamp();
}

/**
 * Ainda dentro da janela de exibição? Fora do admin e do editor.
 */
function fachini_recesso_ativo() {
	if ( is_admin() || fachini_recesso_no_editor() ) {
		return false;
	}
	// Não aparece na página de "Obrigado" (logo após enviar o pedido).
	if ( is_page( 'obrigado' ) ) {
		return false;
	}
	$ate = fachini_recesso_timestamp();
	return $ate > 0 && current_time( 'timestamp' ) < $ate;
}

/**
 * O aviso. Sai escondido em todas as páginas; o script mostra uma vez por
 * sessão. Assim a página continua podendo ficar em cache.
 */
function fachini_recesso_markup() {
	if ( ! fachini_recesso_ativo() ) {
		return;
	}
	$contato = home_url( '/contato/' );
	?>
	<div class="fachini-recesso" role="dialog" aria-modal="true" aria-labelledby="fachini-recesso-titulo" data-ate="<?php echo esc_attr( (string) fachini_recesso_timestamp() ); ?>" hidden>
		<div class="fachini-recesso__caixa" role="document">
			<button type="button" class="fachini-recesso__fechar" aria-label="Fechar aviso">&times;</button>
			<h2 class="fachini-recesso__titulo" id="fachini-recesso-titulo">Comunicado: férias coletivas</h2>
			<div class="fachini-recesso__texto">
				<p>Informamos que estaremos em período de férias coletivas a partir de 18 de dezembro de 2026 a 03 de janeiro de 2027. Durante esse intervalo, nossas atividades e atendimentos estarão temporariamente suspensos.</p>
				<p>Retornaremos às atividades normalmente no dia 04 de janeiro de 2027.</p>
				<p>Agradecemos a compreensão e desejamos a todos um excelente fim de ano, com boas festas e um novo ano repleto de realizações!</p>
			</div>
			<a class="fachini-recesso__botao" href="<?php echo esc_url( $contato ); ?>">Solicitar orçamento</a>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'fachini_recesso_markup', 20 );

/**
 * Estilo do aviso. Cores do design system (navy, vermelho, off-white).
 */
function fachini_recesso_estilo() {
	if ( ! fachini_recesso_ativo() ) {
		return;
	}
	$css = '.fachini-recesso{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(15,15,15,.6);}'
		. '.fachini-recesso[hidden]{display:none;}'
		. '.fachini-recesso__caixa{position:relative;width:100%;max-width:480px;background:#FBFBFB;color:#0F0F0F;border-radius:4px;padding:44px 32px 32px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.3);}'
		. '.fachini-recesso__fechar{position:absolute;top:8px;right:12px;width:40px;height:40px;background:none;border:0;font-size:30px;line-height:1;color:#5C6675;cursor:pointer;}'
		. '.fachini-recesso__fechar:hover,.fachini-recesso__fechar:focus-visible{color:#0F0F0F;}'
		. '.fachini-recesso__titulo{color:#15274E;margin:0 0 16px;font-size:28px;line-height:1.15;}'
		. '.fachini-recesso__texto{font-size:16px;line-height:1.6;margin:0 0 24px;}'
		. '.fachini-recesso__texto p{margin:0 0 12px;}'
		. '.fachini-recesso__texto p:last-child{margin:0;}'
		. '.fachini-recesso__botao{display:inline-block;background:#E01E26;color:#fff !important;text-decoration:none;font-weight:700;text-transform:uppercase;letter-spacing:.05em;font-size:15px;line-height:1;padding:15px 28px;border-radius:4px;}'
		. '.fachini-recesso__botao:hover,.fachini-recesso__botao:focus-visible{background:#B01319;color:#fff !important;}'
		. '@media (max-width:480px){.fachini-recesso__caixa{padding:40px 20px 24px;}.fachini-recesso__titulo{font-size:24px;}}'
		. '@media (prefers-reduced-motion:no-preference){.fachini-recesso__caixa{animation:fachini-recesso-entrada .25s ease-out;}@keyframes fachini-recesso-entrada{from{opacity:0;transform:translateY(12px);}to{opacity:1;transform:none;}}}';
	wp_register_style( 'fachini-recesso', false, array(), FACHINI_CORE_VERSION );
	wp_enqueue_style( 'fachini-recesso' );
	wp_add_inline_style( 'fachini-recesso', $css );
}
add_action( 'wp_enqueue_scripts', 'fachini_recesso_estilo' );

/**
 * Script do aviso (mostrar uma vez por sessão, fechar, conferir a data).
 */
function fachini_recesso_script() {
	if ( ! fachini_recesso_ativo() ) {
		return;
	}
	wp_enqueue_script(
		'fachini-recesso',
		plugins_url( 'assets/recesso.js', FACHINI_CORE_PATH . 'fachini-core.php' ),
		array(),
		FACHINI_CORE_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'fachini_recesso_script' );

<?php
/**
 * Busca do site, igual ao Figma ("OVERLAY SEARCH"): a lupa no fim do menu abre
 * uma camada escura com o campo de pesquisa, os links das categorias
 * ("Explore") e três máquinas em destaque.
 *
 * A lupa é um item do menu principal com a classe "fachini-busca-item" (link
 * "#buscar"). Assim ela aparece no computador e no menu do celular sem mexer
 * no modelo do cabeçalho. O visual e o abrir/fechar ficam no tema filho.
 *
 * O resultado da busca usa o mesmo modelo da listagem /maquinas/ e procura só
 * entre as máquinas.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe do item de menu que abre a busca.
 */
define( 'FACHINI_BUSCA_CLASSE', 'fachini-busca-item' );

/**
 * A busca do site procura só entre as máquinas.
 *
 * Além de limitar às máquinas, liga a busca "inteligente": o termo é comparado
 * com um índice que juntamos para cada máquina (título, série, descrição,
 * especificações, nomes de modelos, modelos ligados e categorias), incluindo
 * uma versão "espremida" dos códigos. Assim "TP40/980", "TP 40/980" e
 * "tp-40-980" encontram a mesma máquina. Ver o bloco "Índice de busca" abaixo.
 */
function fachini_busca_so_maquinas( $consulta ) {
	if ( is_admin() || ! $consulta->is_main_query() || ! $consulta->is_search() ) {
		return;
	}
	$consulta->set( 'post_type', 'maquina' );
	add_filter( 'posts_join', 'fachini_busca_join', 10, 2 );
	add_filter( 'posts_search', 'fachini_busca_where', 10, 2 );
}
add_action( 'pre_get_posts', 'fachini_busca_so_maquinas' );

/**
 * Máquinas em destaque na busca: as marcadas como "Destacar na home" e, se
 * faltar, as mais recentes que têm foto.
 *
 * @return WP_Post[]
 */
function fachini_busca_destaques( $quantas = 3 ) {
	$base = array(
		'post_type'      => 'maquina',
		'post_status'    => 'publish',
		'posts_per_page' => $quantas,
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ),
	);

	$destaques = get_posts(
		array_merge(
			$base,
			array(
				'meta_query' => array(
					'relation' => 'AND',
					array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ),
					array( 'key' => 'destaque_home', 'value' => '1' ),
				),
				'orderby'    => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			)
		)
	);

	if ( count( $destaques ) < $quantas ) {
		$extras    = get_posts(
			array_merge(
				$base,
				array(
					'posts_per_page' => $quantas - count( $destaques ),
					'post__not_in'   => wp_list_pluck( $destaques, 'ID' ),
					'orderby'        => 'date',
					'order'          => 'DESC',
				)
			)
		);
		$destaques = array_merge( $destaques, $extras );
	}

	return $destaques;
}

/**
 * Itens de primeiro nível do menu principal, sem a lupa.
 */
function fachini_busca_menu() {
	$itens = wp_get_nav_menu_items( 'menu-principal' );
	if ( ! $itens ) {
		return '';
	}

	$html = '';
	foreach ( $itens as $item ) {
		if ( (int) $item->menu_item_parent || in_array( FACHINI_BUSCA_CLASSE, (array) $item->classes, true ) ) {
			continue;
		}
		$html .= '<li><a href="' . esc_url( $item->url ) . '">' . esc_html( $item->title ) . '</a></li>';
	}

	return $html ? '<nav class="fachini-busca__menu" aria-label="Menu"><ul>' . $html . '</ul></nav>' : '';
}

/**
 * Campo de pesquisa. O mesmo na camada da busca e na página de resultados.
 */
function fachini_busca_form( $id ) {
	return '<form class="fachini-busca-form" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">'
		. '<label class="fachini-sr" for="' . esc_attr( $id ) . '">Buscar máquinas</label>'
		. '<input id="' . esc_attr( $id ) . '" class="fachini-busca-form__campo" type="search" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="Pesquisa..." autocomplete="off">'
		. '<button class="fachini-busca-form__enviar" type="submit"><span class="fachini-sr">Buscar</span></button>'
		. '</form>';
}

/**
 * A camada da busca, no fim da página. Fica escondida até a lupa ser clicada.
 */
function fachini_busca_camada() {
	if ( is_admin() || ( isset( $_GET['elementor-preview'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$logo_id = (int) get_option( 'fachini_logo_id' );
	$logo    = $logo_id ? wp_get_attachment_image( $logo_id, 'medium', false, array( 'class' => 'fachini-busca__logo-img', 'alt' => 'Fachini Máquinas' ) ) : esc_html( get_bloginfo( 'name' ) );

	$explore = '';
	foreach ( fachini_categorias_principais() as $termo ) {
		$explore .= '<li><a href="' . esc_url( get_term_link( $termo ) ) . '">' . esc_html( $termo->name ) . '</a></li>';
	}

	$cards = '';
	foreach ( fachini_busca_destaques() as $maquina ) {
		$cards .= '<a class="fachini-busca__card" href="' . esc_url( get_permalink( $maquina ) ) . '">'
			. '<span class="fachini-busca__card-foto">' . get_the_post_thumbnail( $maquina, 'medium_large', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '280px' ) ) . '</span>'
			. '<span class="fachini-busca__card-texto">'
			. '<span class="fachini-busca__card-nome">' . esc_html( get_the_title( $maquina ) ) . '</span>'
			. '<span class="fachini-busca__card-ver">Ver detalhes</span>'
			. '</span></a>';
	}

	echo '<div class="fachini-busca" id="fachini-busca" role="dialog" aria-modal="true" aria-label="Busca" hidden>'
		. '<div class="fachini-busca__painel">'
		. '<div class="fachini-busca__topo">'
		. '<a class="fachini-busca__logo" href="' . esc_url( home_url( '/' ) ) . '">' . $logo . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		. fachini_busca_menu() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		. '<button class="fachini-busca__fechar" type="button" data-fachini-fechar><span class="fachini-sr">Fechar a busca</span></button>'
		. '</div>'
		. fachini_busca_form( 'fachini-busca-campo' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		. '<div class="fachini-busca__corpo">'
		. ( $explore ? '<div class="fachini-busca__explore"><p class="fachini-busca__rotulo">Explore</p><ul>' . $explore . '</ul></div>' : '' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		. ( $cards ? '<div class="fachini-busca__destaques">' . $cards . '</div>' : '' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		. '</div></div>'
		. '<div class="fachini-busca__fundo" data-fachini-fechar></div>'
		. '</div>';
}
add_action( 'wp_footer', 'fachini_busca_camada', 5 );

/**
 * Topo da página de resultados: caminho, título com o termo e total.
 */
function fachini_busca_topo() {
	global $wp_query;

	$termo = get_search_query();
	$total = (int) $wp_query->found_posts;

	if ( '' === trim( $termo ) ) {
		$titulo = 'Buscar máquinas';
		$resumo = '';
	} else {
		$titulo = 'Resultados para “' . $termo . '”';
		$resumo = ( 1 === $total ) ? '1 máquina encontrada' : $total . ' máquinas encontradas';
	}

	return '<div class="fachini-busca-topo">'
		. fachini_sc_breadcrumb()
		. '<h1 class="fachini-busca-topo__titulo">' . esc_html( $titulo ) . '</h1>'
		. ( $resumo ? '<p class="fachini-busca-topo__total">' . esc_html( $resumo ) . '</p>' : '' )
		. fachini_busca_form( 'fachini-busca-resultados' )
		. '</div>';
}

/* -------------------------------------------------------------------------
 * Índice de busca (C1 — "a busca não encontra alguns códigos")
 *
 * A busca padrão do WordPress só olha o título e o conteúdo do post. Códigos e
 * medidas da máquina moram nos campos (especificações, nomes de modelos) e nas
 * categorias, então não eram encontrados. Aqui montamos, para cada máquina, um
 * texto de índice guardado em dois campos ocultos:
 *   _fachini_busca_norm   — texto normalizado (minúsculas, sem acento, só
 *                           letras/números separados por espaço) + sinônimos.
 *   _fachini_busca_squash — o mesmo, mas sem espaço nenhum, para casar códigos
 *                           escritos de formas diferentes (TP40/980 = TP 40/980).
 *
 * O índice é refeito ao salvar a máquina e uma vez a cada versão do plugin.
 * ---------------------------------------------------------------------- */

/**
 * Nomes dos campos de índice.
 */
define( 'FACHINI_BUSCA_META_NORM', '_fachini_busca_norm' );
define( 'FACHINI_BUSCA_META_SQUASH', '_fachini_busca_squash' );

/**
 * Palavras curtas e genéricas que não ajudam a diferenciar uma máquina.
 */
function fachini_busca_stopwords() {
	return array( 'de', 'da', 'do', 'das', 'dos', 'com', 'para', 'por', 'em', 'na', 'no', 'ao', 'os', 'as', 'um', 'uma', 'ou', 'the' );
}

/**
 * Lê um campo da máquina (ACF se houver; senão o meta cru).
 */
function fachini_busca_campo( $nome, $post_id ) {
	return function_exists( 'get_field' ) ? get_field( $nome, $post_id ) : get_post_meta( $post_id, $nome, true );
}

/**
 * Transforma qualquer valor (texto, lista, post) em texto simples.
 */
function fachini_busca_stringify( $valor ) {
	if ( is_array( $valor ) ) {
		$saida = '';
		foreach ( $valor as $item ) {
			$saida .= ' ' . fachini_busca_stringify( $item );
		}
		return $saida;
	}
	if ( $valor instanceof WP_Post ) {
		return $valor->post_title;
	}
	if ( is_object( $valor ) ) {
		return isset( $valor->name ) ? (string) $valor->name : '';
	}
	return (string) $valor;
}

/**
 * Normaliza: minúsculas, sem acento, só letras e números separados por espaço.
 */
function fachini_busca_normaliza( $texto ) {
	$texto = (string) $texto;
	if ( function_exists( 'remove_accents' ) ) {
		$texto = remove_accents( $texto );
	}
	$texto = function_exists( 'mb_strtolower' ) ? mb_strtolower( $texto, 'UTF-8' ) : strtolower( $texto );
	$texto = preg_replace( '/[^a-z0-9]+/', ' ', $texto );
	return trim( preg_replace( '/\s+/', ' ', (string) $texto ) );
}

/**
 * Sinônimos simples: quando uma palavra aparece, acrescenta variações para que
 * a máquina também seja encontrada por elas. Lista curta e conservadora; dá
 * para ampliar aqui no futuro.
 */
function fachini_busca_sinonimos( $norm ) {
	$mapa = array(
		'desbobinador'   => 'desbobinadeira bobinadeira',
		'desbobinadeira' => 'desbobinador',
		'cumeeira'       => 'cumieira espigao',
		'forro'          => 'forracao forramento',
		'calha'          => 'calhas rufo rufos',
		'telha'          => 'telhas telhado cobertura',
		'perfiladeira'   => 'perfiladora laminadora',
		'guilhotina'     => 'tesoura',
		'dobradeira'     => 'viradeira',
	);
	$extra = array();
	foreach ( $mapa as $chave => $adiciona ) {
		if ( false !== strpos( ' ' . $norm . ' ', ' ' . $chave . ' ' ) ) {
			$extra[] = $adiciona;
		}
	}
	return $extra ? ' ' . implode( ' ', $extra ) : '';
}

/**
 * Junta todo o texto pesquisável de uma máquina.
 */
function fachini_busca_texto( $post_id ) {
	$partes   = array();
	$partes[] = get_the_title( $post_id );

	foreach ( array( 'modelo_serie', 'descricao_curta', 'especificacoes', 'titulo_modelos' ) as $campo ) {
		$partes[] = fachini_busca_stringify( fachini_busca_campo( $campo, $post_id ) );
	}
	for ( $n = 1; $n <= 6; $n++ ) {
		$partes[] = fachini_busca_stringify( fachini_busca_campo( 'modelo_' . $n . '_nome', $post_id ) );
	}
	for ( $n = 1; $n <= 2; $n++ ) {
		$partes[] = fachini_busca_stringify( fachini_busca_campo( 'aplicacao_' . $n . '_legenda', $post_id ) );
	}

	$partes[] = get_post_field( 'post_excerpt', $post_id );
	$partes[] = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );

	if ( function_exists( 'fachini_maquina_modelos_ligados' ) ) {
		foreach ( (array) fachini_maquina_modelos_ligados( $post_id ) as $modelo ) {
			$partes[] = fachini_busca_stringify( $modelo );
		}
	}

	$termos = wp_get_post_terms( $post_id, 'categoria_maquina', array( 'fields' => 'all' ) );
	if ( ! is_wp_error( $termos ) ) {
		foreach ( $termos as $termo ) {
			if ( is_object( $termo ) && isset( $termo->name ) ) {
				$partes[] = $termo->name;
			}
		}
	}

	return implode( ' ', array_filter( array_map( 'trim', $partes ) ) );
}

/**
 * (Re)grava o índice de uma máquina.
 */
function fachini_busca_indexar( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id || 'maquina' !== get_post_type( $post_id ) ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	$norm = fachini_busca_normaliza( fachini_busca_texto( $post_id ) );
	$norm = trim( preg_replace( '/\s+/', ' ', $norm . fachini_busca_sinonimos( $norm ) ) );

	update_post_meta( $post_id, FACHINI_BUSCA_META_NORM, $norm );
	update_post_meta( $post_id, FACHINI_BUSCA_META_SQUASH, str_replace( ' ', '', $norm ) );
}
add_action( 'save_post_maquina', 'fachini_busca_indexar', 20 );

/**
 * Salvar pelos campos (ACF) também refaz o índice.
 */
function fachini_busca_indexar_acf( $post_id ) {
	if ( is_numeric( $post_id ) ) {
		fachini_busca_indexar( (int) $post_id );
	}
}
add_action( 'acf/save_post', 'fachini_busca_indexar_acf', 20 );

/**
 * Refaz o índice de todas as máquinas. Devolve quantas foram processadas.
 */
function fachini_busca_reindexar_tudo() {
	$ids = get_posts(
		array(
			'post_type'      => 'maquina',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	foreach ( $ids as $id ) {
		fachini_busca_indexar( $id );
	}
	return count( $ids );
}

/**
 * Uma vez por versão do plugin, reconstrói o índice (no painel, sem atrasar a
 * página: roda no fim da requisição).
 */
function fachini_busca_indice_na_versao() {
	if ( ! is_admin() || wp_doing_ajax() ) {
		return;
	}
	if ( get_option( 'fachini_busca_indice_versao' ) === FACHINI_CORE_VERSION ) {
		return;
	}
	add_action(
		'shutdown',
		function () {
			fachini_busca_reindexar_tudo();
			update_option( 'fachini_busca_indice_versao', FACHINI_CORE_VERSION );
		}
	);
}
add_action( 'admin_init', 'fachini_busca_indice_na_versao', 99 );

/**
 * Junta os campos de índice à consulta de busca.
 */
function fachini_busca_join( $join, $consulta ) {
	if ( ! $consulta->is_main_query() || ! $consulta->is_search() ) {
		return $join;
	}
	global $wpdb;
	$join .= " LEFT JOIN {$wpdb->postmeta} fbnorm ON ( fbnorm.post_id = {$wpdb->posts}.ID AND fbnorm.meta_key = '" . esc_sql( FACHINI_BUSCA_META_NORM ) . "' ) ";
	$join .= " LEFT JOIN {$wpdb->postmeta} fbsq ON ( fbsq.post_id = {$wpdb->posts}.ID AND fbsq.meta_key = '" . esc_sql( FACHINI_BUSCA_META_SQUASH ) . "' ) ";
	return $join;
}

/**
 * Substitui a condição de busca padrão pela nossa, sobre o índice.
 *
 * Casa se: (a) todas as palavras do termo aparecem no índice OU no título; ou
 * (b) o termo "espremido" (sem separadores, quando tem número) aparece na
 * versão espremida do índice — é o que faz os códigos baterem.
 */
function fachini_busca_where( $search, $consulta ) {
	if ( ! $consulta->is_main_query() || ! $consulta->is_search() ) {
		return $search;
	}

	global $wpdb;
	$norm = fachini_busca_normaliza( (string) $consulta->get( 's' ) );
	if ( '' === $norm ) {
		return $search; // Busca vazia: mantém o comportamento padrão (lista tudo).
	}

	$squash    = str_replace( ' ', '', $norm );
	$stopwords = fachini_busca_stopwords();
	$tokens    = array_filter(
		explode( ' ', $norm ),
		function ( $t ) use ( $stopwords ) {
			return strlen( $t ) >= 2 && ! in_array( $t, $stopwords, true );
		}
	);

	$ors = array();

	if ( $tokens ) {
		$ands = array();
		foreach ( $tokens as $token ) {
			$like   = '%' . $wpdb->esc_like( $token ) . '%';
			$ands[] = $wpdb->prepare( "( fbnorm.meta_value LIKE %s OR {$wpdb->posts}.post_title LIKE %s )", $like, $like );
		}
		$ors[] = '( ' . implode( ' AND ', $ands ) . ' )';
	}

	if ( strlen( $squash ) >= 3 && preg_match( '/[0-9]/', $squash ) ) {
		$ors[] = $wpdb->prepare( 'fbsq.meta_value LIKE %s', '%' . $wpdb->esc_like( $squash ) . '%' );
	}

	if ( ! $ors ) {
		return $search;
	}

	return ' AND ( ' . implode( ' OR ', $ors ) . ' ) ';
}

/**
 * Aviso de recesso: mostra a janela uma vez por sessão do navegador, deixa
 * fechar por botão, clique no fundo ou Esc, e confere a data limite (para o
 * caso de uma página em cache ainda trazer o HTML depois do prazo).
 */
( function () {
	var el = document.querySelector( '.fachini-recesso' );
	if ( ! el ) {
		return;
	}

	// Prazo passou? Não mostra (protege contra HTML vindo do cache).
	var ate = parseInt( el.getAttribute( 'data-ate' ), 10 );
	if ( ate && Date.now() / 1000 >= ate ) {
		return;
	}

	var CHAVE = 'fachini_recesso_visto';
	try {
		if ( window.sessionStorage && sessionStorage.getItem( CHAVE ) ) {
			return;
		}
	} catch ( e ) {}

	var marcarVisto = function () {
		try {
			if ( window.sessionStorage ) {
				sessionStorage.setItem( CHAVE, '1' );
			}
		} catch ( e ) {}
	};

	var aoTeclar = function ( e ) {
		if ( e.key === 'Escape' || e.keyCode === 27 ) {
			fechar();
		}
	};

	function fechar() {
		el.setAttribute( 'hidden', '' );
		marcarVisto();
		document.removeEventListener( 'keydown', aoTeclar );
	}

	function abrir() {
		el.removeAttribute( 'hidden' );
		document.addEventListener( 'keydown', aoTeclar );
		var botao = el.querySelector( '.fachini-recesso__fechar' );
		if ( botao ) {
			botao.focus();
		}
	}

	var fecharBtn = el.querySelector( '.fachini-recesso__fechar' );
	if ( fecharBtn ) {
		fecharBtn.addEventListener( 'click', fechar );
	}
	el.addEventListener( 'click', function ( e ) {
		if ( e.target === el ) {
			fechar();
		}
	} );
	// Ir para o contato pelo botão também marca como visto.
	var cta = el.querySelector( '.fachini-recesso__botao' );
	if ( cta ) {
		cta.addEventListener( 'click', marcarVisto );
	}

	window.setTimeout( abrir, 700 );
} )();

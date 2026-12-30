<?php

namespace MediaWiki\Extension\SkinPerPage;

use MediaWiki\Context\RequestContext;
use MediaWiki\Html\Html;
use MediaWiki\Output\OutputPage;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Skin\SkinFactory;

class Hooks implements
	\MediaWiki\Output\Hook\OutputPageParserOutputHook,
	\MediaWiki\Parser\Hook\ParserFirstCallInitHook
{
	public function __construct(
		private readonly SkinFactory $skinFactory,
	) {
	}

	/**
	 * Register our extension tag and parser function
	 *
	 * @param Parser $parser
	 * @return bool
	 */
	public function onParserFirstCallInit( $parser ) {
		# Old one for backwards compatibility
		$parser->setHook( 'skin', $this->parserHook( ... ) );
		# Function-style one that users should actually use
		$parser->setFunctionHook( 'useskin', $this->useskinHook( ... ) );
		return true;
	}

	/**
	 * Handler for <skin>foo</skin>
	 * @suppress PhanUnusedPrivateMethodParameter Used as callback with fix signature
	 */
	private function parserHook( string $text, array $attribs, Parser $parser ): string {
		$parser->getOutput()->setExtensionData( 'spp_skin', $text );
		return '';
	}

	/**
	 * Reads the skin key from ParserOutput and sets it as the skin to use for display
	 *
	 * @param OutputPage $out
	 * @param ParserOutput $parserOutput
	 * @return void
	 */
	public function onOutputPageParserOutput( $out, $parserOutput ): void {
		$key = $parserOutput->getExtensionData( 'spp_skin' );
		if ( $key !== null ) {
			$key = strtolower( trim( $key ) );
			// Do *not* use Skin::normalizeKey() because if the requested skin
			// is invalid we want to say so; partial implementation of the
			// logic from normalizeKey() but without the fallback to
			// $wgDefaultSkin or $wgFallbackSkin, and no support for the
			// numeric settings '0' and '2' for the default or for cologneblue.
			$allowedSkins = $this->skinFactory->getAllowedSkins();
			// Make keys lowercase for case-insensitive matching.
			$allowedSkins = array_change_key_case( $allowedSkins, CASE_LOWER );

			if ( !array_key_exists( $key, $allowedSkins ) ) {
				$out->addHTML(
					Html::element(
						'span',
						[ 'class' => 'error' ],
						$out->msg( 'skinperpage-noskin' )
							->plaintextParams( $key )
							->text()
					)
				);
				// Don't try and set the request skin
				return;
			}

			$skin = $this->skinFactory->makeSkin( $key );
			RequestContext::getMain()->setSkin( $skin );
		}
	}

	/**
	 * Handler for {{#useskin:foo}}
	 */
	private function useskinHook( Parser $parser, string $skin = '' ): void {
		$this->parserHook( $skin, [], $parser );
	}
}

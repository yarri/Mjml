<?php
namespace Yarri\Mjml;

class GlobalData {

	public $mediaQueries = [];
	public $backgroundColor = '';
	public $breakpoint = '480px';
	public $title = '';
	public $preview = '';
	public $fonts = [];
	public $style = [];
	public $inlineStyle = []; // raw CSS from <mj-style inline="inline">, applied via CssInliner post-processing
	public $headStyle = []; // map[componentName => callable($breakpoint)] — deduplicated per component type
	public $componentsHeadStyle = []; // array of callables — per-instance (carousel, etc.)
	public $headRaw = [];
	public $defaultAttributes = [];
	public $classAttributes = []; // map[className => [attrName => value]] from mj-class in mj-attributes
	public $htmlAttributes = []; // map[cssSelector => [attrName => value]] from mj-html-attributes

	function addHeadStyle($componentName, $callable){
		$this->headStyle[$componentName] = $callable;
	}

	function addComponentHeadStyle($callable){
		$this->componentsHeadStyle[] = $callable;
	}

	function addMediaQuery($className, $parsedWidth, $unit){
		$this->mediaQueries[$className] = "{ width:{$parsedWidth}{$unit} !important; max-width: {$parsedWidth}{$unit}; }";
	}

	function setBackgroundColor($color){
		if(!is_null($color) && strlen((string)$color) > 0){
			$this->backgroundColor = $color;
		}
	}
}

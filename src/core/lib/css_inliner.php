<?php
namespace Yarri\Mjml\Core\Lib;

/**
 * PHP port of the CSS inlining performed by the "juice" library, as used by
 * mjml-core for `<mj-style inline="inline">` (mjml-core/lib/index.js calls
 * juice(content, {applyStyleTags: false, extraCss: globalData.inlineStyle.join(''), ...})).
 *
 * Supported selector syntax: tag, *, #id, .class (repeatable), [attr],
 * [attr=val]/[attr~=val]/[attr^=val]/[attr$=val]/[attr*=val]/[attr|=val],
 * :not(simple-selector), descendant (" ") and child (">") combinators,
 * comma-separated selector lists.
 *
 * Not supported (selector is skipped, same as juice's "invalid selector" skip
 * path): sibling combinators (+, ~), pseudo-classes other than :not (e.g.
 * :nth-child), pseudo-elements. :hover/:active/:focus/:visited/:link are
 * recognised and skipped on purpose (juice.ignoredPseudos).
 *
 * At-rules (@media, @font-face, @keyframes, ...) inside the inline CSS are
 * dropped entirely — this matches juice being called with
 * insertPreservedExtraCss: false, so such content never reaches the output.
 */
class CssInliner {

	static $nonVisualElements = ['head', 'title', 'base', 'link', 'style', 'meta', 'script', 'noscript'];
	static $ignoredPseudos = ['hover', 'active', 'focus', 'visited', 'link'];

	/**
	 * @param string $html      Full HTML document
	 * @param array  $cssChunks Raw CSS strings from <mj-style inline="inline">
	 * @return string Modified HTML document
	 */
	static function inline($html, array $cssChunks){
		$css = implode("\n", $cssChunks);
		$rules = self::_parseStylesheet($css);
		if(empty($rules)) return $html;

		$doc = new \DOMDocument();
		libxml_use_internal_errors(true);
		$doc->loadHTML($html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
		libxml_clear_errors();
		$xpath = new \DOMXPath($doc);

		$nodeProps = new \SplObjectStorage();

		foreach($rules as $rule){
			if($rule['xpath'] === null) continue;
			$nodes = @$xpath->query($rule['xpath']);
			if(!$nodes) continue;
			foreach($nodes as $node){
				if(!($node instanceof \DOMElement)) continue;
				if(in_array(strtolower($node->nodeName), self::$nonVisualElements, true)) continue;

				if(!$nodeProps->contains($node)){
					$nodeProps[$node] = self::_seedFromInlineStyle($node);
				}
				$props = $nodeProps[$node];
				foreach($rule['declarations'] as $decl){
					$vector = [
						$rule['spec'][0] + ($decl['important'] ? 2 : 0),
						$rule['spec'][1],
						$rule['spec'][2],
						$rule['spec'][3],
						$decl['order'],
					];
					if(!isset($props[$decl['prop']]) || self::_compareVector($vector, $props[$decl['prop']]['vector']) >= 0){
						$props[$decl['prop']] = ['value' => $decl['value'], 'vector' => $vector];
					}
				}
				$nodeProps[$node] = $props;
			}
		}

		foreach($nodeProps as $node){
			$props = $nodeProps[$node];
			if(empty($props)) continue;
			uasort($props, function($a, $b){ return self::_compareVector($a['vector'], $b['vector']); });
			$parts = [];
			foreach($props as $name => $data){
				$parts[] = $name . ': ' . str_replace('"', "'", $data['value']) . ';';
			}
			$node->setAttribute('style', implode(' ', $parts));
		}

		return self::_stripEmptyAttrs($doc->saveHTML());
	}

	/**
	 * juice loads/re-serializes the whole document through cheerio, which
	 * renders empty-string attribute values (e.g. style="") as bare
	 * attributes (e.g. style, no value) on real elements — but leaves markup
	 * embedded in HTML comments (Outlook conditionals) untouched, since that
	 * text is opaque to it. Replicate that for byte-identical output.
	 */
	static function _stripEmptyAttrs($html){
		$segments = preg_split('/(<!--.*?-->)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
		foreach($segments as $i => $seg){
			if(strpos($seg, '<!--') === 0) continue;
			$segments[$i] = preg_replace('/([a-zA-Z_:][-a-zA-Z0-9_:.]*)=""/', '$1', $seg);
		}
		return implode('', $segments);
	}

	static function _compareVector($a, $b){
		$len = min(count($a), count($b));
		for($i = 0; $i < $len; $i++){
			if($a[$i] === $b[$i]) continue;
			return $a[$i] <=> $b[$i];
		}
		return count($a) <=> count($b);
	}

	/**
	 * Seed a node's property map from its existing style="" attribute, acting
	 * as a rule with specificity dimension [1,0,0,0] (juice's "fake selector
	 * with topmost specificity" for existing inline styles).
	 */
	static function _seedFromInlineStyle(\DOMElement $node){
		$props = [];
		$existing = $node->getAttribute('style');
		if($existing === '') return $props;
		foreach(self::_parseDeclarations($existing) as $i => $decl){
			$props[$decl['prop']] = [
				'value' => $decl['value'],
				'vector' => [1 + ($decl['important'] ? 2 : 0), 0, 0, 0, $i],
			];
		}
		return $props;
	}

	/**
	 * Parse a stylesheet into a flat list of
	 * ['xpath' => string|null, 'spec' => [id,class,tag,0], 'declarations' => [...]]
	 * entries, one per selector (comma-separated selectors are split out).
	 * At-rules are skipped entirely.
	 */
	static function _parseStylesheet($css){
		$css = preg_replace('#/\*.*?\*/#s', '', $css);
		$rules = [];
		$len = strlen($css);
		$i = 0;
		$order = 0;

		while($i < $len){
			while($i < $len && ctype_space($css[$i])) $i++;
			if($i >= $len) break;

			$start = $i;
			while($i < $len && $css[$i] !== '{') $i++;
			if($i >= $len) break; // malformed tail, stop parsing

			$selectorText = trim(substr($css, $start, $i - $start));
			$i++; // skip '{'

			$depth = 1;
			$blockStart = $i;
			while($i < $len && $depth > 0){
				if($css[$i] === '{') $depth++;
				elseif($css[$i] === '}') $depth--;
				$i++;
			}
			$blockContent = substr($css, $blockStart, max(0, $i - $blockStart - 1));

			if($selectorText === '' || $selectorText[0] === '@'){
				continue; // skip at-rules (media queries, font-face, keyframes...)
			}

			$declarations = [];
			foreach(self::_parseDeclarations($blockContent) as $decl){
				$decl['order'] = $order++;
				$declarations[] = $decl;
			}
			if(empty($declarations)) continue;

			foreach(self::_splitTopLevel($selectorText, ',') as $selector){
				$selector = trim($selector);
				if($selector === '') continue;
				$compiled = self::_compileSelector($selector);
				$rules[] = [
					'xpath' => $compiled ? $compiled['xpath'] : null,
					'spec' => $compiled ? $compiled['spec'] : [0, 0, 0, 0],
					'declarations' => $declarations,
				];
			}
		}

		return $rules;
	}

	/**
	 * Split declarations on ';' at the top level (ignoring ';' inside quotes
	 * or parens, e.g. data URIs), parse each into prop/value/important.
	 */
	static function _parseDeclarations($block){
		$decls = [];
		foreach(self::_splitTopLevel($block, ';') as $part){
			$part = trim($part);
			if($part === '') continue;
			$pos = strpos($part, ':');
			if($pos === false) continue;
			$prop = trim(substr($part, 0, $pos));
			$value = trim(substr($part, $pos + 1));
			if($prop === '' || $value === '') continue;
			$important = false;
			if(preg_match('/!\s*important\s*$/i', $value)){
				$important = true;
				$value = trim(preg_replace('/!\s*important\s*$/i', '', $value));
			}
			$decls[] = ['prop' => $prop, 'value' => $value, 'important' => $important];
		}
		return $decls;
	}

	/**
	 * Split $str on $delimiter, but only at depth 0 with respect to
	 * (), [] and quoted strings.
	 */
	static function _splitTopLevel($str, $delimiter){
		$parts = [];
		$depth = 0;
		$quote = null;
		$current = '';
		$len = strlen($str);
		for($i = 0; $i < $len; $i++){
			$c = $str[$i];
			if($quote !== null){
				$current .= $c;
				if($c === $quote) $quote = null;
				continue;
			}
			if($c === '"' || $c === "'"){
				$quote = $c;
				$current .= $c;
				continue;
			}
			if($c === '(' || $c === '['){
				$depth++;
				$current .= $c;
				continue;
			}
			if($c === ')' || $c === ']'){
				$depth = max(0, $depth - 1);
				$current .= $c;
				continue;
			}
			if($depth === 0 && $c === $delimiter){
				$parts[] = $current;
				$current = '';
				continue;
			}
			$current .= $c;
		}
		$parts[] = $current;
		return $parts;
	}

	/**
	 * Tokenize a single selector into a sequence of
	 * ['type' => 'compound'|'combinator', 'value' => string].
	 */
	static function _tokenizeSelector($sel){
		$tokens = [];
		$current = '';
		$i = 0;
		$n = strlen($sel);
		while($i < $n){
			$c = $sel[$i];
			if($c === '['){
				$j = strpos($sel, ']', $i);
				if($j === false){ $current .= substr($sel, $i); break; }
				$current .= substr($sel, $i, $j - $i + 1);
				$i = $j + 1;
				continue;
			}
			if($c === ':'){
				if(preg_match('/^::?[a-zA-Z-]+(\([^)]*\))?/', substr($sel, $i), $m)){
					$current .= $m[0];
					$i += strlen($m[0]);
					continue;
				}
			}
			if($c === ' ' || $c === '>' || $c === '+' || $c === '~'){
				if($current !== ''){
					$tokens[] = ['type' => 'compound', 'value' => $current];
					$current = '';
				}
				$comb = ' ';
				if($c === ' '){
					while($i < $n && $sel[$i] === ' ') $i++;
					if($i < $n && in_array($sel[$i], ['>', '+', '~'], true)){
						$comb = $sel[$i];
						$i++;
						while($i < $n && $sel[$i] === ' ') $i++;
					}
				}else{
					$comb = $c;
					$i++;
					while($i < $n && $sel[$i] === ' ') $i++;
				}
				$tokens[] = ['type' => 'combinator', 'value' => $comb];
				continue;
			}
			$current .= $c;
			$i++;
		}
		if($current !== '') $tokens[] = ['type' => 'compound', 'value' => $current];
		return $tokens;
	}

	/**
	 * Parse one compound selector (e.g. "table.cell#id[data-x=y]:not(.foo)")
	 * into its tag/id/class/attr/:not parts, flagging unsupported syntax and
	 * ignored/pseudo-element pseudo-classes.
	 */
	static function _parseCompound($compound){
		$compound = trim($compound);
		if($compound === '') return null;

		$tag = null;
		$ids = [];
		$classes = [];
		$attrs = [];
		$nots = [];
		$unsupported = false;
		$hasIgnoredPseudo = false;
		$hasPseudoElement = false;

		$i = 0;
		$n = strlen($compound);
		if(preg_match('/^(\*|[a-zA-Z][a-zA-Z0-9_-]*)/', $compound, $m)){
			$tag = $m[1];
			$i = strlen($m[1]);
		}

		while($i < $n){
			$rest = substr($compound, $i);
			if($rest[0] === '#' && preg_match('/^#([a-zA-Z0-9_-]+)/', $rest, $m)){
				$ids[] = $m[1];
				$i += strlen($m[0]);
			}elseif($rest[0] === '.' && preg_match('/^\.([a-zA-Z0-9_-]+)/', $rest, $m)){
				$classes[] = $m[1];
				$i += strlen($m[0]);
			}elseif($rest[0] === '[' && preg_match('/^\[([^\]]*)\]/', $rest, $m)){
				$attrs[] = $m[1];
				$i += strlen($m[0]);
			}elseif($rest[0] === ':' && preg_match('/^(::?)([a-zA-Z-]+)(\(([^)]*)\))?/', $rest, $m)){
				$isDouble = ($m[1] === '::');
				$name = strtolower($m[2]);
				$arg = isset($m[4]) ? $m[4] : null;
				if($isDouble || in_array($name, ['before', 'after'], true)){
					$hasPseudoElement = true;
				}elseif(in_array($name, self::$ignoredPseudos, true)){
					$hasIgnoredPseudo = true;
				}elseif($name === 'not' && $arg !== null){
					$nots[] = trim($arg);
				}else{
					$unsupported = true;
				}
				$i += strlen($m[0]);
			}else{
				$unsupported = true;
				break;
			}
		}

		return [
			'tag' => $tag, 'ids' => $ids, 'classes' => $classes, 'attrs' => $attrs, 'nots' => $nots,
			'unsupported' => $unsupported, 'hasIgnoredPseudo' => $hasIgnoredPseudo, 'hasPseudoElement' => $hasPseudoElement,
		];
	}

	static function _compoundSpecificity($compound){
		$id = count($compound['ids']);
		$cls = count($compound['classes']) + count($compound['attrs']);
		$tag = ($compound['tag'] && $compound['tag'] !== '*') ? 1 : 0;
		foreach($compound['nots'] as $notArg){
			$notCompound = self::_parseCompound($notArg);
			if($notCompound && !$notCompound['unsupported']){
				list($nid, $ncls, $ntag) = self::_compoundSpecificity($notCompound);
				$id += $nid;
				$cls += $ncls;
				$tag += $ntag;
			}
		}
		return [$id, $cls, $tag];
	}

	static function _compoundToXPathStep($compound){
		$conds = [];
		if($compound['tag'] && $compound['tag'] !== '*'){
			$conds[] = "name()='" . strtolower($compound['tag']) . "'";
		}
		foreach($compound['ids'] as $id){
			$conds[] = '@id=' . self::_xpathLiteral($id);
		}
		foreach($compound['classes'] as $cls){
			$conds[] = "contains(concat(' ', normalize-space(@class), ' '), " . self::_xpathLiteral(' ' . $cls . ' ') . ')';
		}
		foreach($compound['attrs'] as $attrExpr){
			$cond = self::_attrToXPathCond($attrExpr);
			if($cond !== null) $conds[] = $cond;
		}
		foreach($compound['nots'] as $notArg){
			$notCompound = self::_parseCompound($notArg);
			if($notCompound && !$notCompound['unsupported']){
				$innerStep = self::_compoundToXPathStep($notCompound);
				// turn "*[cond]" into just "cond" (or "true()" for bare "*")
				if(preg_match('/^\*\[(.*)\]$/s', $innerStep, $m)){
					$conds[] = 'not(' . $m[1] . ')';
				}
			}
		}
		return $conds ? ('*[' . implode(' and ', $conds) . ']') : '*';
	}

	static function _attrToXPathCond($expr){
		if(!preg_match('/^([a-zA-Z_:][\w:-]*)\s*([~^$*|]?=)?\s*(.*)$/', trim($expr), $m)) return null;
		$name = $m[1];
		$op = isset($m[2]) ? $m[2] : '';
		if($op === '') return "@{$name}";
		$val = trim(isset($m[3]) ? $m[3] : '');
		$val = trim($val, "\"'");
		$lit = self::_xpathLiteral($val);
		switch($op){
			case '=': return "@{$name}=" . $lit;
			case '~=': return "contains(concat(' ', normalize-space(@{$name}), ' '), " . self::_xpathLiteral(' ' . $val . ' ') . ')';
			case '^=': return "starts-with(@{$name}, " . $lit . ')';
			case '$=': return "substring(@{$name}, string-length(@{$name}) - string-length(" . $lit . ') + 1) = ' . $lit;
			case '*=': return "contains(@{$name}, " . $lit . ')';
			case '|=': return "(@{$name}=" . $lit . ' or starts-with(@' . $name . ', ' . self::_xpathLiteral($val . '-') . '))';
			default: return "@{$name}";
		}
	}

	/** Build a safe XPath string literal, handling values containing quotes. */
	static function _xpathLiteral($s){
		if(strpos($s, "'") === false) return "'" . $s . "'";
		if(strpos($s, '"') === false) return '"' . $s . '"';
		$segments = explode("'", $s);
		$quoted = array_map(function($seg){ return "'" . $seg . "'"; }, $segments);
		return 'concat(' . implode(", \"'\", ", $quoted) . ')';
	}

	/**
	 * Compile a single (non comma-separated) selector into an XPath
	 * expression and its specificity vector [id, class, tag, 0], or null if
	 * unsupported (sibling combinators, unrecognised pseudo-classes, pseudo-
	 * elements, ignored pseudo-classes like :hover).
	 */
	static function _compileSelector($selector){
		$tokens = self::_tokenizeSelector(trim($selector));
		$xpath = '';
		$spec = [0, 0, 0, 0];
		$first = true;
		$pendingCombinator = null;
		$compoundCount = 0;

		foreach($tokens as $tok){
			if($tok['type'] === 'combinator'){
				$pendingCombinator = $tok['value'];
				continue;
			}

			$compound = self::_parseCompound($tok['value']);
			if($compound === null || $compound['unsupported'] || $compound['hasPseudoElement']){
				return null;
			}
			if($compound['hasIgnoredPseudo']){
				return null;
			}

			$step = self::_compoundToXPathStep($compound);
			if($first){
				$xpath .= '//' . $step;
				$first = false;
			}else{
				if($pendingCombinator === '>') $xpath .= '/' . $step;
				elseif($pendingCombinator === ' ') $xpath .= '//' . $step;
				else return null; // '+' / '~' sibling combinators unsupported
			}

			list($id, $cls, $tag) = self::_compoundSpecificity($compound);
			$spec[0] += $id;
			$spec[1] += $cls;
			$spec[2] += $tag;
			$compoundCount++;
		}

		if($compoundCount === 0) return null;
		return ['xpath' => $xpath, 'spec' => $spec];
	}

}

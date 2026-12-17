<?php
class TcBase extends TcSuperbase {

	function _compare_html($expected,$actual){
		// Strip DOCTYPE declaration (PHP expat cannot parse it)
		$expected = preg_replace('/<!doctype[^>]*>/si', '', $expected);
		$actual = preg_replace('/<!doctype[^>]*>/si', '', $actual);
		// Extract body content if full HTML document
		if(preg_match('/<body[^>]*>(.*?)<\/body>/si', $expected, $m)){
			$expected = $m[1];
		}
		if(preg_match('/<body[^>]*>(.*?)<\/body>/si', $actual, $m)){
			$actual = $m[1];
		}
		// Normalize bare & to &amp; so expat XML parser can handle HTML from mjml node.js
		// (Node.js MJML outputs unescaped & in href attributes like ?foo=1&bar=2)
		$expected = preg_replace('/&(?![a-zA-Z#][a-zA-Z0-9]*;)/', '&amp;', $expected);
		$actual = preg_replace('/&(?![a-zA-Z#][a-zA-Z0-9]*;)/', '&amp;', $actual);
		// Normalize carousel random IDs so PHP and Node.js outputs can be compared
		// PHP uses 12-char IDs (bin2hex(random_bytes(6))), Node.js uses 16-char IDs
		$expected = preg_replace('/carousel-(?:[a-z]+-)*[0-9a-f]{12,16}/', 'carousel-ID', $expected);
		$actual = preg_replace('/carousel-(?:[a-z]+-)*[0-9a-f]{12,16}/', 'carousel-ID', $actual);
		// Also normalize mj-menu-checkbox random keys in navbar
		$expected = preg_replace('/(?<=id=")[0-9a-f]{16}(?=")/', 'MENU-KEY', $expected);
		$actual = preg_replace('/(?<=id=")[0-9a-f]{16}(?=")/', 'MENU-KEY', $actual);
		$expected = preg_replace('/(?<=for=")[0-9a-f]{16}(?=")/', 'MENU-KEY', $expected);
		$actual = preg_replace('/(?<=for=")[0-9a-f]{16}(?=")/', 'MENU-KEY', $actual);
		// Normalize bare (valueless) attributes to attr="" so expat can parse them.
		// mj-style inline="inline" runs the whole document through CSS inlining (PHP:
		// CssInliner, Node.js: juice/cheerio); both reserialize empty attr="" values as
		// bare attributes on real elements (but not inside Outlook conditional comments).
		$fixBareAttrs = function($html){
			return preg_replace_callback('/<([a-zA-Z][-a-zA-Z0-9]*)((?:\s+[^<>]*)?)(\/?)>/s', function($m){
				$attrs = preg_replace_callback(
					'/([a-zA-Z_:][-a-zA-Z0-9_:.]*)(=(?:"[^"]*"|\'[^\']*\'))?/',
					function($am){ return $am[1] . (isset($am[2]) && $am[2] !== '' ? $am[2] : '=""'); },
					$m[2]
				);
				return '<' . $m[1] . $attrs . $m[3] . '>';
			}, $html);
		};
		$expected = $fixBareAttrs($expected);
		$actual = $fixBareAttrs($actual);
		$expected = new XMole("<xml>$expected</xml>");
		$actual = new XMole("<xml>$actual</xml>");
		return XMole::AreSame($expected,$actual);
	}

	function assertHtmlEquals($expected,$actual){
		$this->assertTrue($this->_compare_html($expected,$actual),"\n\n### expected ###\n$expected\n\n### actual ###\n$actual\n\n");
	}

	function _mjml_node($src){
		$tmpfile = Files::WriteToTemp($src);

		$cmd = __DIR__ . "/../node_modules/mjml/bin/mjml $tmpfile";
		$output = null;
		$retval = null;
		exec($cmd,$output,$retval);
		$output = join("\n",$output);

		Files::Unlink($tmpfile);

		$this->assertEquals(0,$retval);
		$this->assertTrue(strlen($output)>0);

		return $output;
	}
}

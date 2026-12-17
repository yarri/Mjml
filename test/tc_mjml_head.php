<?php
class TcMjmlHead extends TcBase {

	function test_title(){
		$src = '
			<mjml>
				<mj-head>
					<mj-title>My Newsletter</mj-title>
				</mj-head>
				<mj-body></mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('My Newsletter', $html);
		// must appear inside <title> tag
		$this->assertTrue((bool)preg_match('/<title>[^<]*My Newsletter[^<]*<\/title>/s', $html));
	}

	function test_preview(){
		$src = '
			<mjml>
				<mj-head>
					<mj-preview>Check this out!</mj-preview>
				</mj-head>
				<mj-body></mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('Check this out!', $html);
		$this->assertStringContains('display:none', $html);
		$this->assertStringContains('overflow:hidden', $html);
	}

	function test_breakpoint(){
		$src = '
			<mjml>
				<mj-head>
					<mj-breakpoint width="600px" />
				</mj-head>
				<mj-body>
					<mj-section><mj-column><mj-text>Hi</mj-text></mj-column></mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('min-width:600px', $html);
		$this->assertStringNotContains('min-width:480px', $html);
	}

	function test_style(){
		$src = '
			<mjml>
				<mj-head>
					<mj-style>.custom { color: red; }</mj-style>
				</mj-head>
				<mj-body></mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('.custom { color: red; }', $html);
	}

	function test_font(){
		$src = '
			<mjml>
				<mj-head>
					<mj-font name="Roboto" href="https://fonts.googleapis.com/css?family=Roboto" />
				</mj-head>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-text font-family="Roboto, Arial">Hello</mj-text>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('fonts.googleapis.com/css?family=Roboto', $html);
		$this->assertStringContains('@import url(', $html);
	}

	function test_font_not_included_when_unused(){
		$src = '
			<mjml>
				<mj-head>
					<mj-font name="Roboto" href="https://fonts.googleapis.com/css?family=Roboto" />
				</mj-head>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-text>Hello</mj-text>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		// font not used in font-family → should not be imported
		$this->assertStringNotContains('fonts.googleapis.com/css?family=Roboto', $html);
	}

	function test_attributes_global_default(){
		$src = '
			<mjml>
				<mj-head>
					<mj-attributes>
						<mj-text color="#333333" />
					</mj-attributes>
				</mj-head>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-text>Hello</mj-text>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('color:#333333;', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_attributes_explicit_overrides_default(){
		$src = '
			<mjml>
				<mj-head>
					<mj-attributes>
						<mj-text color="#333333" />
					</mj-attributes>
				</mj-head>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-text color="#ff0000">Hello</mj-text>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('color:#ff0000;', $html);
		$this->assertStringNotContains('color:#333333;', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_html_attributes(){
		$src = '
			<mjml>
				<mj-head>
					<mj-html-attributes>
						<mj-selector path=".custom-section">
							<mj-html-attribute name="data-tracking">newsletter</mj-html-attribute>
						</mj-selector>
					</mj-html-attributes>
				</mj-head>
				<mj-body>
					<mj-section css-class="custom-section">
						<mj-column><mj-text>Hello</mj-text></mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('data-tracking="newsletter"', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_attributes_mj_all(){
		$src = '
			<mjml>
				<mj-head>
					<mj-attributes>
						<mj-all font-family="Georgia, serif" />
					</mj-attributes>
				</mj-head>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-text>Hello</mj-text>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('Georgia, serif', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_style_inline(){
		$src = '
			<mjml>
				<mj-head>
					<mj-style inline="inline">
						.custom { color: red; font-size: 20px; }
					</mj-style>
				</mj-head>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-text>Hello <span class="custom">World</span></mj-text>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		// Inlined onto the matching element (which has no pre-existing style to conflict with)...
		$this->assertTrue((bool)preg_match('/class="custom" style="color: red; font-size: 20px;"/', $html));
		// ...and never emitted into a <style> head block.
		$this->assertStringNotContains('.custom {', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_style_inline_specificity_and_important(){
		$src = '
			<mjml>
				<mj-head>
					<mj-style inline="inline">
						.big { color: red !important; font-size: 20px; }
						a.link, .link2 { text-decoration: underline; }
						td.big { font-weight: bold; }
						span[data-x="y"] { background: yellow; }
						span:not(.skip) { border: 1px solid black; }
					</mj-style>
				</mj-head>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-text css-class="big"><a href="#" class="link">Link</a> <span data-x="y">Tagged</span> <span class="skip">Skip</span></mj-text>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_style_not_inline_still_goes_to_head(){
		$src = '
			<mjml>
				<mj-head>
					<mj-style>.custom { font-family: "Helvetica Neue"; }</mj-style>
				</mj-head>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-text css-class="custom">Hello</mj-text>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('.custom { font-family: "Helvetica Neue"; }', $html);
		$this->assertStringNotContains('style="font-family: &quot;Helvetica Neue&quot;', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_style_inline_reaches_malformed_content(){
		// mj-text/mj-table content that fails strict XML parsing (e.g. an unclosed <br>) is
		// pulled out and replaced with a placeholder before parsing, then restored via strtr()
		// at the very end of Mjml2Html(). CSS inlining must run after that restoration, or it
		// never sees the real markup and silently fails to style it.
		$src = '
			<mjml>
				<mj-head>
					<mj-style inline="inline">
						.test { color: green; font-weight: bold; }
					</mj-style>
				</mj-head>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-text><p class="test">unclosed<br>break</p></mj-text>
							<mj-table><tr><td class="test">table<br>cell</td></tr></mj-table>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('<p class="test" style="color: green; font-weight: bold;">unclosed<br>break</p>', $html);
		$this->assertStringContains('<td class="test" style="color: green; font-weight: bold;">table<br>cell</td>', $html);

		// Unclosed <br> makes this content invalid XML, so it can't go through assertHtmlEquals()
		// (XMole can't parse it) — same limitation as test/tc_issue_malformations_in_content_tags.php.
		$html_node = $this->_mjml_node($src);
		$this->assertStringContains('<p class="test" style="color: green; font-weight: bold;">unclosed<br>break</p>', $html_node);
		$this->assertStringContains('style="color: green; font-weight: bold;">table<br>cell</td>', $html_node);
	}
}

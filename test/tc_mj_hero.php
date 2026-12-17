<?php
class TcMjHero extends TcBase {

	function test_integration_fixed_height(){
		$src = '
			<mjml>
				<mj-body>
					<mj-hero
						background-url="https://example.com/bg.jpg"
						background-color="#1e90ff"
						height="400px"
					>
						<mj-text color="#ffffff">Hero text</mj-text>
					</mj-hero>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('Hero text', $html);
		$this->assertStringContains('bg.jpg', $html);
		$this->assertStringContains('#1e90ff', $html);
		// Outlook VML image
		$this->assertStringContains('<v:image', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_integration_no_background(){
		$src = '
			<mjml>
				<mj-body>
					<mj-hero height="200px" background-color="#ffcc00">
						<mj-text>Simple hero</mj-text>
					</mj-hero>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('Simple hero', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_raw_child_not_wrapped_in_extra_tr_td(){
		// mj-hero wraps every other child in <tr><td>...</td></tr>, mj-raw's own content
		// (here a <tr><td>) must be emitted directly instead, same as in mj-column.
		$src = '
			<mjml>
				<mj-body>
					<mj-hero height="200px" background-color="#ffcc00">
						<mj-raw><tr><td class="raw-cell">raw row</td></tr></mj-raw>
					</mj-hero>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('<tr><td class="raw-cell">raw row</td></tr>', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}
}

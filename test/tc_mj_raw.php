<?php
class TcMjRaw extends TcBase {

	function test_render(){
		$raw = new Yarri\Mjml\Tags\MjRaw(['content' => '<p>Hello raw!</p>']);
		$this->assertEquals('<p>Hello raw!</p>', $raw->render());
	}

	function test_preserves_content_exactly(){
		$content = '<div class="custom">  spaced   content  </div>';
		$raw = new Yarri\Mjml\Tags\MjRaw(['content' => $content]);
		$this->assertEquals($content, $raw->render());

		$content = '<!-- header -->';
		$raw = new Yarri\Mjml\Tags\MjRaw(['content' => $content]);
		$this->assertEquals($content, $raw->render());
	}

	function test_integration(){
		$src = '
			<mjml>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-raw><p class="custom">Raw HTML</p></mj-raw>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('class="custom"', $html);
		$this->assertStringContains('Raw HTML', $html);

		// HTML comments must be preserved during conversion
		$src = '
			<mjml>
				<mj-body>
					<mj-raw><!-- header --></mj-raw>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('<!-- header -->', $html);

		$html_node = $this->_mjml_node($src);
		$this->assertStringContains('<!-- header -->', $html_node);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_not_wrapped_in_extra_tr_td_inside_column(){
		// mj-column wraps every other child in <tr><td>...</td></tr>, but mj-raw's own
		// content (here a <tr><td>) must be emitted directly: wrapping it again would nest
		// a <tr> straight inside that <td>, with no <table> in between — invalid HTML that
		// a real HTML parser (or an email client) silently "fixes" by moving nodes around.
		$src = '
			<mjml>
				<mj-body>
					<mj-section>
						<mj-column>
							<mj-text>intro</mj-text>
							<mj-raw><tr><td class="raw-cell">raw row</td></tr></mj-raw>
						</mj-column>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('<tr><td class="raw-cell">raw row</td></tr>', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}
}

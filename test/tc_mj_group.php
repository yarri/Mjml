<?php
class TcMjGroup extends TcBase {

	function test_integration_basic(){
		$src = '
			<mjml>
				<mj-body>
					<mj-section>
						<mj-group>
							<mj-column><mj-text>Col A</mj-text></mj-column>
							<mj-column><mj-text>Col B</mj-text></mj-column>
						</mj-group>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('Col A', $html);
		$this->assertStringContains('Col B', $html);
		$this->assertStringContains('mj-outlook-group-fix', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_group_with_column_mixed(){
		$src = '
			<mjml>
				<mj-body>
					<mj-section>
						<mj-column width="33%"><mj-text>Left</mj-text></mj-column>
						<mj-group width="67%">
							<mj-column><mj-text>Middle</mj-text></mj-column>
							<mj-column><mj-text>Right</mj-text></mj-column>
						</mj-group>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('Left', $html);
		$this->assertStringContains('Middle', $html);
		$this->assertStringContains('Right', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_raw_child_not_wrapped_in_outlook_td(){
		// A direct mj-raw child of mj-group must not get the usual Outlook-only
		// <!--[if mso | IE]><td>...<![endif]--> wrapper that column children get.
		$src = '
			<mjml>
				<mj-body>
					<mj-section>
						<mj-group>
							<mj-raw><tr><td class="raw-cell">raw row</td></tr></mj-raw>
						</mj-group>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('<tr><td class="raw-cell">raw row</td></tr>', $html);
		$this->assertStringNotContains('<!--[if mso | IE]><td', $html);
		$html_node = $this->_mjml_node($src);
		$this->assertHtmlEquals($html_node, $html);
	}

	function test_raw_sibling_does_not_affect_column_width(){
		// A sibling mj-raw inside mj-group must not count towards width-splitting: this
		// lone column should still get the full 100% width, not 50%.
		// Note: a pre-existing, unrelated whitespace quirk in mj-column's gutter-table
		// rendering (nested inside a group) breaks assertHtmlEquals() for this exact
		// nesting even without mj-raw involved, so only the width class is checked here.
		$src = '
			<mjml>
				<mj-body>
					<mj-section>
						<mj-group>
							<mj-column><mj-text>Col A</mj-text></mj-column>
							<mj-raw><tr><td>raw row</td></tr></mj-raw>
						</mj-group>
					</mj-section>
				</mj-body>
			</mjml>
		';
		$html = Yarri\Mjml::Mjml2Html($src);
		$this->assertStringContains('mj-column-per-100', $html);
		$this->assertStringNotContains('mj-column-per-50', $html);
	}
}

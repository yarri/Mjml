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
		// (Note: only tested with mj-raw as the group's sole child — a column sibling
		// is a separate, still-open issue: nonRawSiblings currently counts mj-raw as a
		// column for width-splitting purposes, which it should not.)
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
}

<?php
/**
 * Unit tests for FC2HtmlParser.
 *
 * @package NExT_FC2Blog2WP
 */

use PHPUnit\Framework\TestCase;

/**
 * @covers FC2HtmlParser
 */
class FC2HtmlParserTest extends TestCase {

	/**
	 * @var FC2HtmlParser
	 */
	private $parser;

	protected function setUp(): void {
		parent::setUp();
		$this->parser = new FC2HtmlParser();
	}

	public function test_extract_title_from_entry_title_heading() {
		$html = '<html><body><h1 class="entryTitle">テスト記事のタイトル</h1></body></html>';
		$this->assertSame( 'テスト記事のタイトル', $this->parser->extractTitle( $html ) );
	}

	public function test_extract_title_returns_empty_when_missing() {
		$html = '<html><body><p>no title here</p></body></html>';
		$this->assertSame( '', $this->parser->extractTitle( $html ) );
	}

	public function test_extract_body_returns_inner_html() {
		$html = '<html><body><div class="l-entryBody"><p>本文テキスト</p></div></body></html>';
		$body = $this->parser->extractBody( $html );
		$this->assertStringContainsString( '<p>', $body );
		$this->assertStringContainsString( '本文テキスト', $body );
	}

	public function test_extract_tags_collects_anchor_text() {
		$html = '<html><body><ul class="entryTag_list">'
			. '<li><a href="#">猫</a></li>'
			. '<li><a href="#">旅行</a></li>'
			. '</ul></body></html>';
		$this->assertSame( array( '猫', '旅行' ), $this->parser->extractTags( $html ) );
	}

	public function test_extract_date_from_split_spans() {
		$html = '<html><body><div class="entryDate">'
			. '<span class="entryDate_y">2026</span>'
			. '<span class="entryDate_m">3</span>'
			. '<span class="entryDate_d">1</span>'
			. '</div></body></html>';
		$this->assertSame( '2026-03-01 00:00:00', $this->parser->extractDate( $html ) );
	}

	public function test_extract_monthly_archive_urls_resolves_relative() {
		$html = '<html><body><a href="blog-date-202603.html">2026/03</a></body></html>';
		$urls = $this->parser->extractMonthlyArchiveUrls( $html, 'https://example.blog.fc2.com/' );
		$this->assertSame(
			array( 'https://example.blog.fc2.com/blog-date-202603.html' ),
			$urls
		);
	}

	public function test_extract_post_urls_filters_and_resolves() {
		$html = '<html><body>'
			. '<a href="blog-entry-12.html">post 12</a>'
			. '<a href="blog-entry-34.html?foo=bar">post 34</a>'
			. '<a href="blog-category-1.html">not a post</a>'
			. '</body></html>';
		$urls = $this->parser->extractPostUrls( $html, 'https://example.blog.fc2.com/' );
		$this->assertSame(
			array(
				'https://example.blog.fc2.com/blog-entry-12.html',
				'https://example.blog.fc2.com/blog-entry-34.html',
			),
			$urls
		);
	}

	public function test_extract_post_urls_deduplicates() {
		$html = '<html><body>'
			. '<a href="blog-entry-12.html">a</a>'
			. '<a href="blog-entry-12.html#comments">b</a>'
			. '</body></html>';
		$urls = $this->parser->extractPostUrls( $html, 'https://example.blog.fc2.com/' );
		$this->assertSame(
			array( 'https://example.blog.fc2.com/blog-entry-12.html' ),
			$urls
		);
	}

	public function test_extract_post_urls_ignores_other_hosts() {
		$html = '<html><body>'
			. '<a href="blog-entry-1.html">same host</a>'
			. '<a href="https://evil.example/blog-entry-2.html">other host</a>'
			. '<a href="//169.254.169.254/blog-entry-3.html">metadata</a>'
			. '<a href="https://example.blog.fc2.com@evil.example/blog-entry-4.html">userinfo</a>'
			. '</body></html>';
		$urls = $this->parser->extractPostUrls( $html, 'https://example.blog.fc2.com/' );
		$this->assertSame(
			array( 'https://example.blog.fc2.com/blog-entry-1.html' ),
			$urls
		);
	}

	public function test_extract_monthly_archive_urls_ignores_other_hosts() {
		$html = '<html><body>'
			. '<a href="blog-date-202603.html">2026/03</a>'
			. '<a href="http://127.0.0.1/blog-date-202602.html">local</a>'
			. '</body></html>';
		$urls = $this->parser->extractMonthlyArchiveUrls( $html, 'https://example.blog.fc2.com/' );
		$this->assertSame(
			array( 'https://example.blog.fc2.com/blog-date-202603.html' ),
			$urls
		);
	}

	public function test_extract_post_urls_resolves_protocol_relative_same_host() {
		$html = '<html><body><a href="//example.blog.fc2.com/blog-entry-5.html">p</a></body></html>';
		$urls = $this->parser->extractPostUrls( $html, 'https://example.blog.fc2.com/' );
		$this->assertSame(
			array( 'https://example.blog.fc2.com/blog-entry-5.html' ),
			$urls
		);
	}

	/**
	 * @dataProvider provide_fc2_urls
	 */
	public function test_is_fc2_url( $url, $expected ) {
		$this->assertSame( $expected, FC2HtmlParser::isFc2Url( $url ) );
	}

	public function provide_fc2_urls() {
		return array(
			'subdomain blog'      => array( 'https://example.blog.fc2.com/', true ),
			'path-style blog'     => array( 'https://blog.fc2.com/example/', true ),
			'image cdn'           => array( 'https://blog-imgs-1.fc2.com/a/b.jpg', true ),
			'other host'          => array( 'https://example.com/', false ),
			'fc2 in query'        => array( 'https://evil.example/?fc2.com', false ),
			'look-alike suffix'   => array( 'https://evilfc2.com/', false ),
			'userinfo trick'      => array( 'https://fc2.com@evil.example/', false ),
			'non-http scheme'     => array( 'file:///etc/passwd', false ),
			'ftp scheme'          => array( 'ftp://example.blog.fc2.com/', false ),
			'protocol-relative'   => array( '//example.blog.fc2.com/', false ),
			'empty'               => array( '', false ),
		);
	}
}

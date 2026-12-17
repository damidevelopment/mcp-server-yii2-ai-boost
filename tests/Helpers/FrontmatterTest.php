<?php

declare(strict_types=1);

namespace codechap\yii2boost\tests\Helpers;

use PHPUnit\Framework\TestCase;
use codechap\yii2boost\Helpers\Frontmatter;

class FrontmatterTest extends TestCase
{
    public function testReturnsEmptyArrayWithoutFrontmatter(): void
    {
        $this->assertSame([], Frontmatter::parse("# Title\n\nname: not frontmatter\n"));
        $this->assertNull(Frontmatter::extract("# Title\n"));
    }

    public function testParsesSingleLineValues(): void
    {
        $md = <<<'MD'
---
name: my-skill
description: "Use when \"quoted\" words appear: anywhere."
version: 1.0.0
---
# Body
MD;

        $data = Frontmatter::parse($md);

        $this->assertSame('my-skill', $data['name']);
        $this->assertSame('Use when "quoted" words appear: anywhere.', $data['description']);
    }

    public function testParsesFoldedBlockScalar(): void
    {
        $md = <<<'MD'
---
name: bdd-scenario-implementer
description: >
  Implement step definitions using
  @badeball/cypress-cucumber-preprocessor. Triggers: "step definitions",
  "cypress cucumber".
---
# Body
MD;

        $data = Frontmatter::parse($md);

        $this->assertSame(
            "Implement step definitions using @badeball/cypress-cucumber-preprocessor. "
            . "Triggers: \"step definitions\", \"cypress cucumber\".\n",
            $data['description']
        );
    }

    public function testParsesFoldedBlockScalarWithStripChomping(): void
    {
        $md = "---\ndescription: >-\n  First line\n  second line.\n---\n";

        $this->assertSame('First line second line.', Frontmatter::parse($md)['description']);
    }

    public function testParsesLiteralBlockScalar(): void
    {
        $md = "---\ndescription: |\n  First line\n  second line.\n---\n";

        $data = Frontmatter::parse($md);

        $this->assertSame("First line\nsecond line.\n", $data['description']);
        $this->assertSame('First line second line.', Frontmatter::toSingleLine($data['description']));
    }

    public function testParsesMultiLinePlainScalar(): void
    {
        $md = <<<'MD'
---
name: kb-conflict-detect
description:
  Scan `knowledgebase/claims/` for contradictions and write conflict files to
  `knowledgebase/conflicts/`. Never resolves conflicts.
---
# Body
MD;

        $this->assertSame(
            'Scan `knowledgebase/claims/` for contradictions and write conflict files to '
            . '`knowledgebase/conflicts/`. Never resolves conflicts.',
            Frontmatter::parse($md)['description']
        );
    }

    public function testAcceptsCrlfLineEndingsAndBom(): void
    {
        $md = "\xEF\xBB\xBF---\r\nname: win\r\ndescription: >-\r\n  Written\r\n  on Windows.\r\n---\r\nBody\r\n";

        $data = Frontmatter::parse($md);

        $this->assertSame('win', $data['name']);
        $this->assertSame('Written on Windows.', $data['description']);
    }

    public function testAcceptsClosingDelimiterAtEndOfFile(): void
    {
        $this->assertSame(['name' => 'only-frontmatter'], Frontmatter::parse("---\nname: only-frontmatter\n---"));
    }

    public function testStopsAtFirstClosingDelimiter(): void
    {
        $md = "---\nname: first\n---\n# Body\n\n---\n\nname: second\n";

        $this->assertSame(['name' => 'first'], Frontmatter::parse($md));
    }

    public function testFallsBackToLineReaderForInvalidYaml(): void
    {
        // A colon followed by a space inside a multi-line plain scalar is invalid YAML.
        $md = <<<'MD'
---
name: "broken"
description:
  Use when X. Triggers: "a", "b"
  and more.
---
MD;

        $data = Frontmatter::parse($md);

        $this->assertSame('broken', $data['name']);
        $this->assertSame('Use when X. Triggers: "a", "b" and more.', $data['description']);
    }

    public function testFallbackDropsBareBlockIndicator(): void
    {
        // The unclosed flow sequence makes the whole block invalid YAML.
        $md = "---\nname: x\ndescription: >\n  Folded text\n  on two lines.\ntags: [unclosed\n---\n";

        $data = Frontmatter::parse($md);

        $this->assertSame('Folded text on two lines.', $data['description']);
        $this->assertSame('[unclosed', $data['tags']);
    }

    public function testToSingleLineCollapsesWhitespace(): void
    {
        $this->assertSame('a b c', Frontmatter::toSingleLine("  a\n\n b\t c \n"));
    }

    public function testToSingleLineReturnsEmptyStringForNonScalars(): void
    {
        $this->assertSame('', Frontmatter::toSingleLine(null));
        $this->assertSame('', Frontmatter::toSingleLine(['a', 'b']));
    }
}

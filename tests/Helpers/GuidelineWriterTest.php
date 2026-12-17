<?php

declare(strict_types=1);

namespace codechap\yii2boost\tests\Helpers;

use PHPUnit\Framework\TestCase;
use codechap\yii2boost\Helpers\GuidelineWriter;

class GuidelineWriterTest extends TestCase
{
    private string $skillsPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->skillsPath = sys_get_temp_dir() . '/boost-skills-' . uniqid('', true);
        mkdir($this->skillsPath);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->skillsPath . '/*/SKILL.md') ?: [] as $file) {
            unlink($file);
            rmdir(dirname($file));
        }
        rmdir($this->skillsPath);
        parent::tearDown();
    }

    public function testDiscoverSkillsReadsEveryDescriptionStyle(): void
    {
        $this->writeSkill('a-single-line', "name: a-single-line\ndescription: \"One line.\"\n");
        $this->writeSkill('b-folded', "name: b-folded\ndescription: >\n  Folded: across\n  two lines.\n");
        $this->writeSkill('c-plain', "name: c-plain\ndescription:\n  Plain scalar\n  across two lines.\n");
        $this->writeSkill('d-literal', "name: d-literal\ndescription: |\n  Literal\n  block.\n");

        $this->assertSame([
            ['name' => 'a-single-line', 'description' => 'One line.'],
            ['name' => 'b-folded', 'description' => 'Folded: across two lines.'],
            ['name' => 'c-plain', 'description' => 'Plain scalar across two lines.'],
            ['name' => 'd-literal', 'description' => 'Literal block.'],
        ], GuidelineWriter::discoverSkills($this->skillsPath));
    }

    public function testDiscoverSkillsFallsBackToDirectoryName(): void
    {
        $this->writeSkill('no-name', "description: Only a description.\n");

        $this->assertSame(
            [['name' => 'no-name', 'description' => 'Only a description.']],
            GuidelineWriter::discoverSkills($this->skillsPath)
        );
    }

    private function writeSkill(string $dir, string $frontmatter): void
    {
        mkdir($this->skillsPath . '/' . $dir);
        file_put_contents(
            $this->skillsPath . '/' . $dir . '/SKILL.md',
            "---\n" . $frontmatter . "---\n\n# " . $dir . "\n"
        );
    }
}

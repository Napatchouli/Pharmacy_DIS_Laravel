<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ConsultationCase;
use App\Support\QuestionTypeCatalog;

class KnowledgeGraphBuilder
{
    /** @return array{nodes: array<int, array<string, mixed>>, edges: array<int, array<string, string>>, width: int, height: int} */
    public function build(): array
    {
        $nodes = [];
        $nodeIds = [];
        $edges = [];
        $edgeKeys = [];
        $typeCounts = ['case' => 0, 'article' => 0, 'tag' => 0, 'question_type' => 0];
        $typeColumns = [
            'case' => [120, 240, 360],
            'article' => [440, 560, 680],
            'tag' => [800, 900, 1000],
            'question_type' => [1120, 1210],
        ];
        $questionTypeLabels = QuestionTypeCatalog::options();

        $addNode = function (string $id, string $type, string $label, ?string $href = null) use (&$nodes, &$nodeIds, &$typeCounts, $typeColumns): void {
            if (isset($nodeIds[$id])) {
                return;
            }

            $index = $typeCounts[$type]++;
            $columns = $typeColumns[$type];
            $column = $columns[$index % count($columns)];
            $row = intdiv($index, count($columns));

            $nodes[] = [
                'id' => $id,
                'type' => $type,
                'label' => $label,
                'href' => $href,
                'x' => $column + (($index % 2) * 20 - 10),
                'y' => 72 + ($row * 72),
            ];
            $nodeIds[$id] = true;
        };

        $addEdge = function (string $source, string $target) use (&$edges, &$edgeKeys): void {
            $key = $source.'|'.$target;
            if (isset($edgeKeys[$key])) {
                return;
            }

            $edges[] = ['source' => $source, 'target' => $target];
            $edgeKeys[$key] = true;
        };

        ConsultationCase::query()
            ->whereNull('redacted_at')
            ->where('status', '!=', 'deleted')
            ->with(['keywordTags', 'questionTypeSelections'])
            ->orderBy('id')
            ->get()
            ->each(function (ConsultationCase $case) use ($addNode, $addEdge, $questionTypeLabels): void {
                $caseId = 'case-'.$case->id;
                $addNode($caseId, 'case', $case->subject, route('cases.show', ['case' => $case->id]));
                foreach ($case->keywordTags as $tag) {
                    $tagId = 'tag-'.$tag->id;
                    $addNode($tagId, 'tag', $tag->name);
                    $addEdge($caseId, $tagId);
                }
                foreach ($case->questionTypeSelections as $selection) {
                    $type = (string) $selection->type;
                    $typeId = 'question-type-'.$type;
                    $addNode($typeId, 'question_type', $questionTypeLabels[$type] ?? $type);
                    $addEdge($caseId, $typeId);
                }
            });

        Article::query()
            ->where('status', 'published')
            ->whereNotNull('published_revision_id')
            ->whereNull('redacted_at')
            ->with(['publishedRevision.keywordTags', 'publishedRevision.questionTypeSelections'])
            ->orderBy('id')
            ->get()
            ->each(function (Article $article) use ($addNode, $addEdge, $questionTypeLabels): void {
                $revision = $article->publishedRevision;
                if ($revision === null || $revision->redacted_at !== null) {
                    return;
                }

                $articleId = 'article-'.$article->id;
                $addNode($articleId, 'article', $revision->title, route('articles.show', ['article' => $article->id]));
                foreach ($revision->keywordTags as $tag) {
                    $tagId = 'tag-'.$tag->id;
                    $addNode($tagId, 'tag', $tag->name);
                    $addEdge($articleId, $tagId);
                }
                foreach ($revision->questionTypeSelections as $selection) {
                    $type = (string) $selection->type;
                    $typeId = 'question-type-'.$type;
                    $addNode($typeId, 'question_type', $questionTypeLabels[$type] ?? $type);
                    $addEdge($articleId, $typeId);
                }
            });

        $maxRows = 1;
        foreach ($typeCounts as $type => $count) {
            $maxRows = max($maxRows, (int) ceil($count / count($typeColumns[$type])));
        }

        return [
            'nodes' => $nodes,
            'edges' => $edges,
            'width' => 1260,
            'height' => max(560, 72 + (($maxRows - 1) * 72) + 72),
        ];
    }
}

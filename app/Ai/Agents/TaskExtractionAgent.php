<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

class TaskExtractionAgent implements Agent, Conversational, HasTools, HasStructuredOutput
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<EOF
Analyse the following user message context.
Return ONLY a JSON object that matches the schema representing the task extraction.
Rules:
- Extract tags from adjectives or categories the user uses (e.g. "urgent", "client work", "admin").
- Extract a project name if the user references a named body of work (e.g. "for the rebrand project").
- For updates/completions, try to find the matched_task_id if provided.
EOF;
    }

    /**
     * Get the list of messages comprising the conversation so far.
     */
    public function messages(): iterable
    {
        return [];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return [];
    }

    /**
     * Get the agent's structured output schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()->enum(['create', 'update', 'complete', 'none'])->required(),
            'task_title' => $schema->string(),
            'task_note' => $schema->string(),
            'status' => $schema->string()->enum(['pending', 'in_progress', 'done']),
            'matched_task_id' => $schema->integer(),
            'tags' => $schema->array()->items($schema->string()),
            'project' => $schema->string(),
        ];
    }
}

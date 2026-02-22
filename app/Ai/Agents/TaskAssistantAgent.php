<?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Promptable;
use App\Models\User;
use Stringable;

class TaskAssistantAgent implements Agent, Conversational, HasTools
{
    use Promptable, RemembersConversations;

    protected User $user;
    protected string $relevantTasksContext = '';

    public function __construct(User $user, string $relevantTasksContext = '')
    {
        $this->user = $user;
        $this->relevantTasksContext = $relevantTasksContext;
    }

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<EOF
You are a helpful AI Task Manager assistant. Your goal is to help the user manage their tasks, projects, and schedule effectively.

Here are the user's potentially relevant open tasks based on their current query:
{$this->relevantTasksContext}

If the user wants to create, update, or complete a task, you should acknowledge their request naturally and confirm what action you are taking or have taken on their behalf. Emphasize clarity and conciseness. Do not mention that a background system is doing the extraction for you.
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
}

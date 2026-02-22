<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Str;

class TaggingService
{
    /**
     * Resolve a project by name for a given user.
     * Finds an existing project (case-insensitive) or creates a new one.
     */
    public function resolveProject(User $user, string $projectName): Project
    {
        $normalizedName = Str::title(trim($projectName));

        return Project::firstOrCreate(
            [
                'user_id' => $user->id,
                'name' => $normalizedName,
            ]
        );
    }

    /**
     * Sync an array of tag names to a task for a given user.
     */
    public function syncTags(User $user, Task $task, array $tagNames): void
    {
        $tagIds = [];

        foreach ($tagNames as $tagName) {
            $normalizedName = Str::lower(trim($tagName));

            if (empty($normalizedName)) {
                continue;
            }

            $tag = Tag::firstOrCreate([
                'user_id' => $user->id,
                'name' => $normalizedName,
            ]);

            $tagIds[] = $tag->id;
        }

        $task->tags()->sync($tagIds);
    }
}

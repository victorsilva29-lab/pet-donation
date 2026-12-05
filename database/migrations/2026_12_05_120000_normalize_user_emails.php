<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')->get(['id', 'email']);
        $normalized = $users->groupBy(fn (object $user): string => mb_strtolower(trim($user->email)));
        $duplicates = $normalized->filter(fn ($group): bool => $group->count() > 1)->keys();

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException('Existem contas com e-mails repetidos ao ignorar maiúsculas e minúsculas. Resolva essas duplicidades antes de normalizar os e-mails.');
        }

        foreach ($users as $user) {
            $email = mb_strtolower(trim($user->email));
            if ($email !== $user->email) {
                DB::table('users')->where('id', $user->id)->update(['email' => $email]);
            }
        }

        if (DB::getSchemaBuilder()->hasTable('password_reset_tokens')) {
            $tokens = DB::table('password_reset_tokens')->get(['email', 'token', 'created_at']);
            $latestTokens = $tokens->groupBy(fn (object $token): string => mb_strtolower(trim($token->email)))
                ->map(fn ($group) => $group->sortByDesc('created_at')->first());

            DB::table('password_reset_tokens')->delete();
            foreach ($latestTokens as $email => $token) {
                DB::table('password_reset_tokens')->insert([
                    'email' => $email,
                    'token' => $token->token,
                    'created_at' => $token->created_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Os e-mails originais não podem ser recuperados após a normalização.
    }
};

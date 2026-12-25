<?php

namespace App\Http\Middleware;

use App\Services\V1\AI\AiCreditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route-level fail-closed AI Credits guard.
 *
 * Blocks any AI-consuming request BEFORE file writes, OCR, STT, or LLM calls
 * if the authenticated Student/Teacher has no active paid plan or 0 remaining credits.
 *
 * Usage:
 *   ->middleware('ai.credits')
 *   ->middleware('ai.credits:conditional_reanalyze') // only checks when request `reanalyze` is truthy
 */
class EnsureHasAiCredits
{
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        if ($mode === 'conditional_reanalyze' && ! $request->boolean('reanalyze')) {
            return $next($request);
        }

        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => __('messages.unauthenticated'),
                'error_code' => 'UNAUTHENTICATED',
            ], Response::HTTP_UNAUTHORIZED);
        }

        app(AiCreditService::class)->assertCanStartAi(
            $user,
            AiCreditService::MIN_AI_ACTION_CREDITS,
            $request->path()
        );

        return $next($request);
    }
}

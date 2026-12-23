<?php
// Normalize provider diagnostics without including raw request or response data.
namespace hexa_package_openai\Api;

/** Expose only narrow machine codes and recognized rejection reasons. */
final class ProviderError extends \RuntimeException
{
    /** Keep diagnostic metadata outside the message used by callers for retry decisions. */
    public function __construct(public readonly int $status, public readonly string $reason, public readonly ?string $providerCode)
    {
        parent::__construct('provider_http_'.$status);
    }

    /** Classify only known rejection text, since provider messages can echo credentials. */
    public static function response(int $status, string $body): self
    {
        // Summary: Distinguish rate, credit, billing, permission and model failures.
        // Issue: HTTP status alone lost the upstream reason for blocked streaming calls.
        // Solution: Read only a bounded error envelope and map it to non-secret diagnostics.
        $json = json_decode(substr($body,0,8192),true);
        $error = $json['error'] ?? [];
        $data = is_array($error) ? $error : [];
        $raw = $data['code'] ?? $json['code'] ?? $data['type'] ?? '';
        $code = is_string($raw) && preg_match('/^[a-zA-Z][a-zA-Z_0-9.-]{0,45}$/D',$raw) && !preg_match('/^(sk|key|xai|bearer)[-_]/i',$raw) ? $raw : null;
        $message = strtolower(implode(' ',array_filter([$code,$data['type'] ?? null,$data['message'] ?? null,
            $json['message'] ?? null,is_string($error)?$error:null],'is_string')));
        $reason = match (true) {
            (bool)preg_match('/billing.hard.limit|billing.limit|spend(ing)? limit|monthly budget/',$message) => 'billing_limit',
            (bool)preg_match('/insufficient.quota|exceeded your current quota|quota exceeded/',$message) => 'insufficient_quota',
            (bool)preg_match('/rate.limit|too many requests|tokens per min|requests per min/',$message) => 'rate_limit',
            (bool)preg_match('/credits?.{0,35}(exhausted|depleted)|no (remaining )?credits|does(n.t| not) have (any )?credits|out of credits|insufficient (credits|balance)/',$message) => 'insufficient_credits',
            (bool)preg_match('/(team|account).{0,60}(blocked|suspended|disabled)/',$message) => 'account_disabled',
            (bool)preg_match('/(region|country|territory)/',$message) => 'region_restricted',
            (bool)preg_match('/(model).{0,60}(unavailable|access|not found)|access to (the )?model/',$message) => 'model_access',
            (bool)preg_match('/permission|unauthorized|access denied|forbidden/',$message) => 'permission_denied',
            default => 'unspecified',
        };
        return new self($status,$reason,$code);
    }
}

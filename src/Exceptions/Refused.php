<?php

namespace BlueprintManager\Exceptions;

/**
 * Something the user asked for that the library won't do, with the reason in
 * words they can act on. It answers the browser itself and stays out of the log.
 */
class Refused extends \RuntimeException
{
    private int $status;

    public function __construct(string $message, int $status = 422)
    {
        parent::__construct($message);
        $this->status = $status;
    }

    public static function because(string $key, array $values = [], int $status = 422): self
    {
        return new self(trans('blueprint-manager::orders.refused.' . $key, $values), $status);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function report(): void
    {
    }

    public function render()
    {
        return response()->json(['success' => false, 'message' => $this->getMessage()], $this->status);
    }
}

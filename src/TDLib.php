<?php

declare(strict_types=1);

namespace Thisismzm\TdlibPhpFfi;

use FFI;
use InvalidArgumentException;

final class TDLib
{
    private const TDLIB_HEADER_FILE = <<<'HEADER'
        int td_create_client_id();
        void td_send(int client_id, const char *request);
        const char* td_receive(double timeout);
        const char* td_execute(const char *request);
        HEADER;

    private readonly FFI $ffi;

    /**
     * @param string $tdlibFilePath A file path/name to the `libtdjson` shared library
     *
     * @throws InvalidArgumentException If the library cannot be loaded
     */
    public function __construct(string $tdlibFilePath)
    {
        try {
            $this->ffi = FFI::cdef(self::TDLIB_HEADER_FILE, $tdlibFilePath);
        } catch (FFI\Exception $exception) {
            throw new InvalidArgumentException(
                sprintf('Failed loading TDLib library "%s": %s', $tdlibFilePath, $exception->getMessage()),
                0,
                $exception,
            );
        }
    }

    /**
     * Returns an opaque identifier of a new TDLib instance.
     * The TDLib instance will not send updates until the first request is sent to it.
     */
    public function createClientId(): int
    {
        return $this->ffi->td_create_client_id();
    }

    /**
     * Sends a request to the TDLib client. May be called from any thread.
     *
     * @param int    $clientId TDLib client id
     * @param string $request  JSON-serialized request to TDLib
     */
    public function send(int $clientId, string $request): void
    {
        $this->ffi->td_send($clientId, $request);
    }

    /**
     * Receives incoming updates and request responses.
     * Must not be called simultaneously from two different threads.
     *
     * @param float $timeout Maximum number of seconds to wait for new data
     *
     * @return string|null Incoming update or request response, or null if the timeout expires
     */
    public function receive(float $timeout): ?string
    {
        return $this->ffi->td_receive($timeout);
    }

    /**
     * Synchronously executes a TDLib request.
     * Only requests documented as "Can be called synchronously" are allowed.
     *
     * @param string $request JSON-serialized request to TDLib
     *
     * @return string|null JSON-serialized response
     */
    public function execute(string $request): ?string
    {
        return $this->ffi->td_execute($request);
    }
}

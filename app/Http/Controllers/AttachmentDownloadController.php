<?php

namespace App\Http\Controllers;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\UploadServiceOrderAttachment;
use App\Domain\ServiceOrders\Attachments\AttachmentCipher;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Download da foto da OS (SEC-015, T-09): rota autenticada com link assinado de 5 minutos; a Policy repete a
 * autorizacao por recurso; anexo de outra loja ou removido responde 404; cada acesso grava security_events.
 */
final class AttachmentDownloadController extends Controller
{
    public function __invoke(Request $request, string $attachment, RecordSecurityEvent $registro): Response
    {
        /** @var User $user */
        $user = $request->user();
        $anexo = ServiceOrderAttachment::query()->whereNull('deleted_at')->where('public_id', $attachment)->firstOrFail();
        Gate::forUser($user)->authorize('view', $anexo);

        $disco = Storage::disk(UploadServiceOrderAttachment::DISK);
        abort_unless($disco->exists($anexo->storage_key), 404);
        // Decisao do dono (2026-11-29): a foto fica criptografada no disco; aqui e aberta so na memoria.
        $bytes = AttachmentCipher::open((string) $disco->get($anexo->storage_key));

        $registro->handle(DB::connection(), SecurityEventType::AttachmentDownloaded, $anexo->store_id, [
            'attachment_id' => $anexo->id,
            'service_order_id' => $anexo->service_order_id,
        ], userId: $user->id);

        return response($bytes, 200, [
            'Content-Type' => $anexo->mime_type,
            'Content-Length' => (string) strlen($bytes),
            'Content-Disposition' => 'inline; filename="foto-'.$anexo->id.'.jpg"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}

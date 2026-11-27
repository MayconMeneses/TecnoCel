<?php

namespace App\Domain\Settings\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Attachments\ReprocessImage;
use App\Domain\Settings\StoreLogo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Troca ou remove o logotipo da loja (D-57), so administrador (store.settings.manage) com senha recente. A imagem passa
 * pela mesma validacao e recodificacao das fotos da OS (tipo real, tamanho, sem EXIF nem bytes alheios; transparencia
 * vira fundo branco), tem as bordas cortadas e e reduzida a 600 px no maior lado. Logo transparente com partes claras
 * (feito para fundo escuro) vai sobre fundo quase preto, para as letras brancas nao sumirem no papel. Fica na auditoria so com o fato e um resumo do arquivo.
 */
class UpdateStoreLogo
{
    /** Fundo do logotipo feito para fundo escuro (quase preto). */
    public const FUNDO_ESCURO = 0x111418;

    public function __construct(private readonly ReprocessImage $reprocessar, private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, string $caminhoTemporario): void
    {
        $this->autorizar($ator);
        $bytes = $this->prepare($caminhoTemporario);

        DB::transaction(function () use ($ator, $bytes): void {
            Storage::disk(StoreLogo::DISK)->put(StoreLogo::path($ator->store_id), $bytes);
            $this->auditoria->handle($ator, AuditAction::StoreLogoChanged, null, null, 'Logotipo da loja', [], ['logo' => 'imagem '.substr(hash('sha256', $bytes), 0, 12)]);
        });
    }

    /**
     * Valida e prepara a imagem do logotipo (JPEG de ate 600 px, bordas cortadas, fundo escuro quando precisa), sem
     * gravar nada. Tambem gerou a logo padrao do termo (resources/brand/logo-termo.jpg) a partir da marca do sistema.
     */
    public function prepare(string $caminhoTemporario): string
    {
        $foto = $this->reprocessar->handle($caminhoTemporario);
        $original = @imagecreatefromstring((string) file_get_contents($caminhoTemporario));
        $escuro = $original !== false && $this->feitoParaFundoEscuro($original);
        // Logo com fundo transparente e partes claras (letras brancas) foi feito para fundo escuro: no papel branco essas
        // partes sumiriam. Nesse caso ele vai sobre um fundo quase preto; senao, fica como a foto recodificada (fundo branco).
        $img = $escuro ? $this->sobreFundo($original, self::FUNDO_ESCURO) : @imagecreatefromstring($foto->bytes);
        if ($img === false) {
            throw ValidationException::withMessages(['logo' => 'Não foi possível ler a imagem. Escolha outro arquivo.']);
        }
        // Corta as bordas da cor do fundo (antes transparentes), para o desenho ocupar o espaco no termo.
        $cortada = @imagecropauto($img, IMG_CROP_THRESHOLD, 0.08, $escuro ? self::FUNDO_ESCURO : 0xFFFFFF);
        if ($cortada instanceof \GdImage && imagesx($cortada) > 8 && imagesy($cortada) > 8) {
            $img = $escuro ? $this->comMargem($cortada, self::FUNDO_ESCURO) : $cortada;
        }
        $maior = max(imagesx($img), imagesy($img));
        $menor = $maior > StoreLogo::MAX_SIDE ? imagescale($img, max(1, intdiv(imagesx($img) * StoreLogo::MAX_SIDE, $maior))) : $img;
        ob_start();
        imagejpeg($menor === false ? $img : $menor, null, 88);

        return (string) ob_get_clean();
    }

    public function remove(User $ator): void
    {
        $this->autorizar($ator);
        if (! StoreLogo::exists($ator->store_id)) {
            return;
        }
        DB::transaction(function () use ($ator): void {
            Storage::disk(StoreLogo::DISK)->delete(StoreLogo::path($ator->store_id));
            $this->auditoria->handle($ator, AuditAction::StoreLogoChanged, null, null, 'Logotipo da loja', ['logo' => 'imagem'], ['logo' => 'removido']);
        });
    }

    /** Transparente e com a maior parte do desenho clara (ex.: letras brancas): feito para fundo escuro. */
    private function feitoParaFundoEscuro(\GdImage $img): bool
    {
        $l = imagesx($img);
        $a = imagesy($img);
        $passoX = max(1, intdiv($l, 160));
        $passoY = max(1, intdiv($a, 160));
        [$transparentes, $visiveis, $claros] = [0, 0, 0];
        for ($y = 0; $y < $a; $y += $passoY) {
            for ($x = 0; $x < $l; $x += $passoX) {
                $cor = imagecolorsforindex($img, imagecolorat($img, $x, $y));
                if ($cor['alpha'] > 100) {
                    $transparentes++;
                } elseif ($cor['alpha'] < 40) {
                    $visiveis++;
                    $claros += ($cor['red'] > 215 && $cor['green'] > 215 && $cor['blue'] > 215) ? 1 : 0;
                }
            }
        }

        return $transparentes > 0 && $visiveis > 0 && $claros * 100 >= $visiveis * 25;
    }

    private function sobreFundo(\GdImage $img, int $cor): \GdImage
    {
        $tela = imagecreatetruecolor(imagesx($img), imagesy($img));
        imagefill($tela, 0, 0, $cor);
        imagealphablending($tela, true);
        imagecopy($tela, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));

        return $tela;
    }

    /** Margem de 6% da cor do fundo em volta do desenho cortado, para o logo nao encostar na borda. */
    private function comMargem(\GdImage $img, int $cor): \GdImage
    {
        $m = max(4, intdiv(max(imagesx($img), imagesy($img)) * 6, 100));
        $tela = imagecreatetruecolor(imagesx($img) + 2 * $m, imagesy($img) + 2 * $m);
        imagefill($tela, 0, 0, $cor);
        imagecopy($tela, $img, $m, $m, 0, 0, imagesx($img), imagesy($img));

        return $tela;
    }

    private function autorizar(User $ator): void
    {
        if (! $ator->hasPermission(Permission::StoreSettingsManage)) {
            throw new AuthorizationException('Sem permissão para alterar os dados da loja.');
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }
    }
}

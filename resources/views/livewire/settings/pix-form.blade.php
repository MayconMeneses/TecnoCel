{{-- D-67: Pix da loja. Com a chave, cada venda no Pix mostra o QR com o valor; sem ela, a imagem de reserva. --}}
<section class="cartao" aria-labelledby="titulo-pix" data-pix-loja>
    <h2 id="titulo-pix">Pix da loja</h2>
    <p class="dica">Com a chave, o nome e a cidade, o sistema gera em cada venda o QR Code do Pix já com o valor, e o cliente não digita nada. O QR não confirma o pagamento sozinho: confira no app do banco antes de entregar.</p>
    @if ($pixMessage !== '')
        <p class="aviso sucesso" role="status">{{ $pixMessage }}</p>
    @endif
    @if ($savedKeyInvalid)
        <p class="aviso erro" role="alert" data-pix-chave-invalida>A chave salva não está no formato do Pix e o banco não a encontra ao ler o QR. Escolha o tipo da chave e salve de novo.</p>
    @endif
    <form wire:submit="save">
        <div class="campos-linha">
            <p>
                <label for="pix-key-type">Tipo da chave</label>
                <select id="pix-key-type" wire:model="pixKeyType">
                    <option value="">Escolha</option>
                    @foreach ($types as $valor => $rotulo)
                        <option value="{{ $valor }}">{{ $rotulo }}</option>
                    @endforeach
                </select>
                @error('pixKeyType') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="pix-key">Chave Pix</label>
                <input id="pix-key" type="text" wire:model="pixKey" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="77" placeholder="Celular com DDD, CPF, CNPJ, e-mail ou aleatória">
                @error('pixKey') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        </div>
        <p class="dica">Celular: digite com DDD; o sistema coloca o +55, como o Pix exige.</p>
        <div class="campos-linha">
            <p>
                <label for="pix-name">Nome do recebedor (até 25 letras)</label>
                <input id="pix-name" type="text" wire:model="pixName" autocomplete="off" maxlength="40">
                @error('pixName') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="pix-city">Cidade (até 15 letras)</label>
                <input id="pix-city" type="text" wire:model="pixCity" autocomplete="off" maxlength="30">
                @error('pixCity') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        </div>
        <p class="acoes"><button type="submit" class="principal"><x-icone nome="salvar" />Salvar Pix</button></p>
    </form>
    @if ($example && $example['copyPaste'])
        <div class="pix-previa" data-pix-previa>
            <img src="{{ $example['qr'] }}" alt="Exemplo do QR Code do Pix da loja com R$ 1,00" width="160" height="160">
            <p class="dica">Exemplo com R$ 1,00. Leia com o app do banco para conferir o nome do recebedor antes de usar nas vendas.</p>
        </div>
    @endif

    <h3>Imagem do QR de reserva (opcional)</h3>
    <p class="dica">Se ainda não cadastrou a chave, envie a foto ou imagem do QR Code da conta (até 25 MB). Ela aparece no Pix das vendas, e o cliente digita o valor.</p>
    @if ($image)
        <p><img class="logo-previa" src="{{ $image }}" alt="QR Code de reserva da loja" width="160" height="160"></p>
    @endif
    <form wire:submit="saveImage">
        <p>
            <label for="pix-image">Escolher imagem do QR</label>
            <input id="pix-image" type="file" wire:model="pixImage" accept="image/jpeg,image/png,image/webp">
            @error('pixImage') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p class="acoes">
            <button type="submit" class="suave" wire:loading.attr="disabled" wire:target="pixImage,saveImage"><x-icone nome="salvar" />Salvar imagem do QR</button>
            @if ($image)
                <button class="perigo" type="button" wire:click="removeImage" wire:confirm="Remover a imagem do QR?"><x-icone nome="lixeira" />Remover imagem do QR</button>
            @endif
        </p>
    </form>
</section>

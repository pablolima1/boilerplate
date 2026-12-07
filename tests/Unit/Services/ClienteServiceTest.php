<?php

use App\Data\ClienteFiltrosData;
use App\Data\ClienteFormData;
use App\Enums\ClienteStatus;
use App\Enums\SortDirection;
use App\Enums\Uf;
use App\Models\Cliente;
use App\Models\User;
use App\Services\ClienteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

function formData(array $overrides = []): ClienteFormData
{
    return ClienteFormData::from([
        'nome' => 'Empresa Exemplo LTDA',
        'cpf_cnpj' => '11222333000181',
        'telefone' => '1132345678',
        'email' => 'contato@exemplo.com.br',
        'cep' => '01310100',
        'logradouro' => 'Avenida Paulista',
        'numero' => '1000',
        'complemento' => null,
        'bairro' => 'Bela Vista',
        'cidade' => 'São Paulo',
        'uf' => 'SP',
        'status' => 'ativo',
        ...$overrides,
    ]);
}

beforeEach(function () {
    $this->service = new ClienteService;
    $this->user = User::factory()->create();
});

it('cria um cliente vinculado ao usuário', function () {
    $cliente = $this->service->criar($this->user, formData());

    expect($cliente->exists)->toBeTrue()
        ->and($cliente->user_id)->toBe($this->user->id)
        ->and($cliente->uf)->toBe(Uf::SP)
        ->and($cliente->status)->toBe(ClienteStatus::Ativo);
});

it('atualiza um cliente', function () {
    $cliente = Cliente::factory()->for($this->user)->create();

    $this->service->atualizar($cliente, formData(['nome' => 'Outro Nome', 'status' => 'inativo']));

    expect($cliente->fresh())
        ->nome->toBe('Outro Nome')
        ->status->toBe(ClienteStatus::Inativo);
});

it('exclui um cliente', function () {
    $cliente = Cliente::factory()->for($this->user)->create();

    $this->service->excluir($cliente);

    expect(Cliente::query()->count())->toBe(0);
});

describe('listar', function () {
    it('retorna somente clientes do usuário', function () {
        Cliente::factory()->count(2)->for($this->user)->create();
        Cliente::factory()->count(2)->create();

        expect($this->service->listar($this->user, new ClienteFiltrosData)->total())->toBe(2);
    });

    it('busca por nome, e-mail, documento e telefone', function (string $busca) {
        Cliente::factory()->for($this->user)->create([
            'nome' => 'Carla Mendes',
            'email' => 'carla@exemplo.com.br',
            'cpf_cnpj' => '52998224725',
            'telefone' => '21987654321',
        ]);
        Cliente::factory()->for($this->user)->create(['nome' => 'Outro', 'email' => 'outro@x.com', 'telefone' => '11911112222']);

        $resultado = $this->service->listar($this->user, new ClienteFiltrosData(busca: $busca));

        expect($resultado->total())->toBe(1)
            ->and($resultado->items()[0]->nome)->toBe('Carla Mendes');
    })->with(['mendes', 'carla@', '529.982', '98765-4321']);

    it('filtra por status', function () {
        Cliente::factory()->count(2)->for($this->user)->ativo()->create();
        Cliente::factory()->for($this->user)->inativo()->create();

        $resultado = $this->service->listar($this->user, new ClienteFiltrosData(status: ClienteStatus::Inativo));

        expect($resultado->total())->toBe(1);
    });

    it('ordena pelo campo e direção informados', function () {
        Cliente::factory()->for($this->user)->create(['nome' => 'Bruno']);
        Cliente::factory()->for($this->user)->create(['nome' => 'Ana']);
        Cliente::factory()->for($this->user)->create(['nome' => 'Carlos']);

        $asc = $this->service->listar($this->user, new ClienteFiltrosData);
        $desc = $this->service->listar($this->user, new ClienteFiltrosData(direcao: SortDirection::Desc));

        expect(collect($asc->items())->pluck('nome')->all())->toBe(['Ana', 'Bruno', 'Carlos'])
            ->and(collect($desc->items())->pluck('nome')->all())->toBe(['Carlos', 'Bruno', 'Ana']);
    });

    it('pagina com o tamanho padrão', function () {
        Cliente::factory()->count(ClienteFiltrosData::POR_PAGINA + 1)->for($this->user)->create();

        $resultado = $this->service->listar($this->user, new ClienteFiltrosData);

        expect($resultado->count())->toBe(ClienteFiltrosData::POR_PAGINA)
            ->and($resultado->lastPage())->toBe(2);
    });
});

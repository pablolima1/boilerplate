<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\ClienteFiltrosData;
use App\Data\ClienteFormData;
use App\Models\Cliente;
use App\Models\User;
use App\Support\Documento;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Regras de negócio de clientes.
 *
 * Recebe DTOs ou primitivos (nunca Request) e devolve Models/coleções (nunca respostas HTTP).
 * Operações que alterarem mais de uma tabela devem ficar dentro de DB::transaction().
 */
final class ClienteService
{
    /**
     * Lista os clientes do usuário com busca, filtro de status, ordenação e paginação.
     *
     * @return LengthAwarePaginator<int, Cliente>
     */
    public function listar(User $user, ClienteFiltrosData $filtros): LengthAwarePaginator
    {
        return Cliente::query()
            ->whereBelongsTo($user)
            ->when($filtros->busca, fn (Builder $query, string $busca) => $this->aplicarBusca($query, $busca))
            ->when($filtros->status, fn (Builder $query, $status) => $query->where('status', $status))
            ->orderBy($filtros->ordenar->value, $filtros->direcao->value)
            ->orderBy('id')
            ->paginate(ClienteFiltrosData::POR_PAGINA)
            ->withQueryString();
    }

    public function criar(User $user, ClienteFormData $dados): Cliente
    {
        $cliente = new Cliente($dados->toModelAttributes());
        $cliente->user()->associate($user);
        $cliente->save();

        return $cliente;
    }

    public function atualizar(Cliente $cliente, ClienteFormData $dados): Cliente
    {
        $cliente->update($dados->toModelAttributes());

        return $cliente;
    }

    public function excluir(Cliente $cliente): void
    {
        $cliente->delete();
    }

    /**
     * Busca por nome, e-mail ou documento/telefone (com ou sem máscara).
     *
     * @param  Builder<Cliente>  $query
     */
    private function aplicarBusca(Builder $query, string $busca): void
    {
        $documento = Documento::clean($busca);

        $query->where(function (Builder $query) use ($busca, $documento): void {
            $query->where('nome', 'like', "%{$busca}%")
                ->orWhere('email', 'like', "%{$busca}%");

            if (strlen($documento) >= 3) {
                $query->orWhere('cpf_cnpj', 'like', "%{$documento}%")
                    ->orWhere('telefone', 'like', "%{$documento}%");
            }
        });
    }
}

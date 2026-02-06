<?php
// de uma olhada professor não testei kkkk mas o senhor pode testar kkk
// desseeeee tamanho kakakakkakak
class Produto
{
    private $nome;
    private $preco;
    private $estoque;

    public function __construct(string $nome, float $preco, int $estoque)
    {
        $this->nome = $nome;
        $this->preco = max(0, $preco);     // não aceita preço negativo
        $this->estoque = max(0, $estoque);
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function getPreco(): float
    {
        return $this->preco;
    }

    public function getEstoque(): int
    {
        return $this->estoque;
    }

    public function baixarEstoque(int $qtd): void
    {
        if ($qtd > $this->estoque) {
            throw new Exception("Estoque insuficiente do produto {$this->nome}");
        }
        $this->estoque -= $qtd;
    }

    public function devolverAoEstoque(int $qtd): void
    {
        $this->estoque += $qtd;
    }
}

abstract class Cliente
{
    protected $id;
    protected $nome;

    public function __construct(int $id, string $nome)
    {
        $this->id = $id;
        $this->nome = $nome;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    abstract public function desconto(): float;
}

class ClienteComum extends Cliente
{
    public function desconto(): float
    {
        return 0.0;
    }
}

class ClienteVip extends Cliente
{
    public function desconto(): float
    {
        return 0.10; // 10%
    }
}

class Item
{
    private $produto;
    private $quantidade;

    public function __construct(Produto $produto, int $quantidade)
    {
        if ($quantidade < 1) {
            throw new Exception("Quantidade inválida");
        }

        $this->produto = $produto;
        $this->quantidade = $quantidade;
    }

    public function getProduto(): Produto
    {
        return $this->produto;
    }

    public function getQuantidade(): int
    {
        return $this->quantidade;
    }

    public function subtotal(): float
    {
        return $this->produto->getPreco() * $this->quantidade;
    }
}

class Pedido
{
    private $id;
    private $cliente;
    private $itens = [];
    private $status = 'aberto';
    private $valorTotal = 0.0;

    public function __construct(int $id, Cliente $cliente)
    {
        $this->id = $id;
        $this->cliente = $cliente;
    }

    public function adicionar(Produto $produto, int $qtd): void
    {
        if ($this->status !== 'aberto') {
            throw new Exception("Pedido já foi finalizado ou cancelado");
        }

        $produto->baixarEstoque($qtd);
        $this->itens[] = new Item($produto, $qtd);
    }

    private function calcularTotalBruto(): float
    {
        $total = 0.0;
        foreach ($this->itens as $item) {
            $total += $item->subtotal();
        }
        return $total;
    }

    public function fechar(): void
    {
        if ($this->status !== 'aberto') {
            throw new Exception("Pedido não está mais aberto");
        }

        $bruto = $this->calcularTotalBruto();
        $desc = $this->cliente->desconto();

        $this->valorTotal = $bruto * (1 - $desc);
        $this->status = 'pago';
    }

    public function marcarComoEnviado(): void
    {
        if ($this->status !== 'pago') {
            throw new Exception("Só pode enviar pedido pago");
        }
        $this->status = 'enviado';
    }

    public function cancelar(): void
    {
        if ($this->status === 'enviado' || $this->status === 'cancelado') {
            throw new Exception("Não dá pra cancelar nesse status");
        }

        foreach ($this->itens as $item) {
            $item->getProduto()->devolverAoEstoque($item->getQuantidade());
        }

        $this->status = 'cancelado';
        $this->valorTotal = 0.0;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCliente(): Cliente
    {
        return $this->cliente;
    }

    public function getItens(): array
    {
        return $this->itens;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function valor(): float
    {
        if ($this->status === 'aberto') {
            return $this->calcularTotalBruto();
        }
        return $this->valorTotal;
    }
}

// --------------------------------------------
// Exemplos de uso
// --------------------------------------------

$produtos = [
    new Produto("Camiseta Básica", 49.90, 120),
    new Produto("Calça Jeans", 129.90, 45),
    new Produto("Tênis Casual", 199.00, 28),
];

$clientes = [
    new ClienteComum(1, "João da Silva"),
    new ClienteVip(2, "Mariana Costa")
];

try {
    $p1 = new Pedido(1001, $clientes[0]);
    $p1->adicionar($produtos[0], 2);
    $p1->adicionar($produtos[1], 1);
    $p1->fechar();

    echo "Pedido #{$p1->getId()}: R$ " . number_format($p1->valor(), 2, ',', '.') . " - {$p1->getStatus()}\n";

    $p2 = new Pedido(1002, $clientes[1]);
    $p2->adicionar($produtos[2], 1);
    $p2->fechar();
    $p2->marcarComoEnviado();

    echo "Pedido #{$p2->getId()}: R$ " . number_format($p2->valor(), 2, ',', '.') . " - {$p2->getStatus()}\n";

    // descomente se quiser testar

} catch (Exception $e) {
    echo "Erro: " . $e->getMessage() . "\n";
}
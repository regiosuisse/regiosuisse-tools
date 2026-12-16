<?php

namespace App\DoctrineExtensions;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\TokenType;
use Doctrine\ORM\Query\SqlWalker;

class RandFunction extends FunctionNode
{
    public $seed = null;

    public function parse(\Doctrine\ORM\Query\Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER); // Match RAND
        $parser->match(TokenType::T_OPEN_PARENTHESIS);

        // Check if a seed is provided
        if (!$parser->getLexer()->isNextToken(TokenType::T_CLOSE_PARENTHESIS)) {
            $this->seed = $parser->ArithmeticPrimary();
        }

        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    public function getSql(SqlWalker $sqlWalker): string
    {
        return 'RAND(' . ($this->seed ? $this->seed->dispatch($sqlWalker) : '') . ')';
    }
}

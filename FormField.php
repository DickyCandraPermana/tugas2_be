<?php

class Input
{
  public $label;
  public $id;
  public $name;

  function __construct(string $label, string $id, string $name)
  {
    $this->label = $label;
    $this->id = $id;
    $this->name = $name;
  }
}

class InputMulti extends Input
{
  public $options;

  function __construct(string $label, string $id, string $name, array $options)
  {
    parent::__construct($label, $id, $name);
    $this->options = $options;
  }
}

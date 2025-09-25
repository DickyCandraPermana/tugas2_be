<?php

class Layout
{
  private $content = '';
  public function __construct()
  {
    $this->content .= '
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Yessa Salon</title>
      <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    </head>
    <body class="bg-gray-100 text-gray-800">
      <div class="container mx-auto p-4">
    ';
  }

  public function addContent($content)
  {
    $this->content .= $content;
  }

  public function render()
  {
    echo $this->content .= '
      </div>
    </body>
    </html>';
  }
}

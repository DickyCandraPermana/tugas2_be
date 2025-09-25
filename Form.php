<?php


require_once 'FormField.php';

class Form
{
  private $form = '';

  function __construct(string $action, string $method = "post")
  {
    $this->form .= '<form action="' . htmlspecialchars($action) . '" method="' . htmlspecialchars($method) . '" class="space-y-4">';
  }

  function addHidden(string $name, string $value)
  {
    $this->form .= '<input type="hidden" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($value) . '" />';
  }

  function addInput(Input $input, string $type = "text")
  {
    $this->form .= '
    <div>
      <label for="' . $input->id . '" class="block text-sm font-medium text-gray-700">' . htmlspecialchars($input->label) . '</label>
      <input type="' . htmlspecialchars($type) . '" name="' . htmlspecialchars($input->name) . '" id="' . htmlspecialchars($input->id) . '" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" />
    </div>';
  }

  function addTextArea(Input $input)
  {
    $this->form .= '
    <div>
      <label for="' . $input->id . '" class="block text-sm font-medium text-gray-700">' . htmlspecialchars($input->label) . '</label>
      <textarea name="' . htmlspecialchars($input->name) . '" id="' . htmlspecialchars($input->id) . '" cols="40" rows="5" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"></textarea>
    </div>
    ';
  }

  function addCheckBox(InputMulti $input)
  {
    $this->form .= '
    <div>
      <label class="block text-sm font-medium text-gray-700">' . htmlspecialchars($input->label) . '</label>';
    foreach ($input->options as $key => $label) {
      $this->form .= '
      <div class="flex items-center">
        <input type="checkbox" name="' . htmlspecialchars($input->name) . '[]" id="' . htmlspecialchars($input->name . $key) . '" value="' . htmlspecialchars($key) . '" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500" />
        <label for="' . htmlspecialchars($input->name . $key) . '" class="ml-2 block text-sm text-gray-900">' . htmlspecialchars($label) . '</label>
      </div>';
    }
    $this->form .= '</div>';
  }

  function addRadioInput(InputMulti $input)
  {
    $this->form .= '
    <div>
      <label class="block text-sm font-medium text-gray-700">' . htmlspecialchars($input->label) . '</label>';
    foreach ($input->options as $key => $label) {
      $this->form .= '
      <div class="flex items-center">
        <input type="radio" name="' . htmlspecialchars($input->name) . '" id="' . htmlspecialchars($input->name . $key) . '" value="' . htmlspecialchars($key) . '" class="h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500" />
        <label for="' . htmlspecialchars($input->name . $key) . '" class="ml-2 block text-sm text-gray-900">' . htmlspecialchars($label) . '</label>
      </div>';
    }
    $this->form .= '</div>';
  }

  function addSelect(InputMulti $input)
  {
    $this->form .= '
    <div>
      <label for="' . htmlspecialchars($input->name) . '" class="block text-sm font-medium text-gray-700">' . htmlspecialchars($input->label) . '</label>
      <select name="' . htmlspecialchars($input->name) . '" id="' . htmlspecialchars($input->name) . '" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">';
    foreach ($input->options as $key => $label) {
      $this->form .= '
        <option value="' . htmlspecialchars($key) . '">' . htmlspecialchars($label) . '</option>';
    }
    $this->form .= '</select></div>';
  }

  function addSubmit(string $text)
  {
    $this->form .= '<input type="submit" value="' . htmlspecialchars($text) . '" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" />';
  }

  function render()
  {
    return $this->form . "</form>";
  }
}

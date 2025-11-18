<?php


/** @var \Icinga\Application\Modules\Module $this */

use Icinga\Application\Modules\Module;

$section = $this->menuSection(N_('Customdocs'), [
    'url' => 'customdocs/file',
    'icon' => 'file-word',
    'permission' => 'customdocs/file',
    'priority' => 910
]);

if(!(Module::exists('toplevelview') && Module::get('toplevelview')->isRegistered())){
    $this->provideJsFile('vendor/codemirror/codemirror.js');
    $this->provideJsFile('vendor/codemirror/mode/yaml.js');
    $this->provideJsFile('vendor/codemirror/addon/dialog/dialog.js');
    $this->provideJsFile('vendor/codemirror/addon/search/searchcursor.js');
    $this->provideJsFile('vendor/codemirror/addon/search/search.js');
    $this->provideJsFile('vendor/codemirror/addon/search/matchesonscrollbar.js');
    $this->provideJsFile('vendor/codemirror/addon/search/jump-to-line.js');
    $this->provideJsFile('vendor/codemirror/addon/fold/foldcode.js');
    $this->provideJsFile('vendor/codemirror/addon/fold/foldgutter.js');
    $this->provideJsFile('vendor/codemirror/addon/fold/indent-fold.js');
}

$this->provideCssFile('vendor/codemirror/codemirror.css');
$this->provideCssFile('vendor/codemirror/addon/dialog/dialog.css');
$this->provideCssFile('vendor/codemirror/addon/search/matchesonscrollbar.css');
$this->provideCssFile('vendor/codemirror/addon/fold/foldgutter.css');



?>

<?php

$section->add(N_('Files'))
    ->setUrl('customdocs/file')
    ->setPermission('customdocs/file')
    ->setPriority(30);


$this->providePermission(
    'customdocs/file',
    $this->translate('Allow the user to list files')
);

$this->providePermission(
    'customdocs/file/upload',
    $this->translate('Allow uploading files')
);

/**
 * permission removed to use this in dashboards

$this->providePermission(
    'customdocs/file/view',
    $this->translate('Allow viewing files')
);
**/
$this->providePermission(
    'customdocs/file/download',
    $this->translate('Allow download files')
);

$this->providePermission(
    'customdocs/file/delete',
    $this->translate('Allow deleting files')
);

?>
<?php

$this->provideRestriction(
    'customdocs/filter/projects',
    $this->translate('Restrict access to the Projects and its files that match the comma separated list')
);

?>
<?php

$this->providePermission('customdocs/project', $this->translate('allow access to project'));
$this->providePermission('customdocs/project/modify', $this->translate('allow to create or edit projects'));

$section->add(N_('Project'))
    ->setUrl('customdocs/project')
    ->setPermission('customdocs/project')
    ->setPriority(30);

$this->provideConfigTab('config/project', array(
    'title' => $this->translate('Projects'),
    'label' => $this->translate('Projects'),
    'url' => 'project'
));

?>

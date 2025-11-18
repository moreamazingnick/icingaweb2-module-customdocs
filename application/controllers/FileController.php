<?php

namespace Icinga\Module\Customdocs\Controllers;

use Icinga\Application\Logger;
use Icinga\Exception\Http\HttpException;
use Icinga\Exception\Http\HttpMethodNotAllowedException;
use Icinga\Exception\Http\HttpNotFoundException;
use Icinga\Module\Customdocs\Html\PlainHtml;
use Icinga\Module\Customdocs\FilesTable;
use Icinga\Module\Customdocs\Forms\FileUploadForm;
use Icinga\Module\Customdocs\MdParser;
use Icinga\Module\Customdocs\ProjectIniRepository;
use Icinga\Module\Customdocs\MdRenderer;
use Icinga\Module\Customdocs\ProjectRestrictor;
use Icinga\Module\Customdocs\Forms\EditForm;

use Icinga\Web\Notification;
use Icinga\Web\UrlParams;
use ipl\Html\Html;
use ipl\Web\Compat\CompatController;
use ipl\Web\Layout\Content;
use ipl\Web\Widget\ButtonLink;

class FileController extends CompatController
{
    /** @var UrlParams */
    protected $params;
    protected $path;
    protected $blacklist=[".php"];

    public function content()
    {
        if ($this->content === null) {
            $this->view->content = $this->content = new Content();
        }

        return $this->content;
    }
    protected $db;

    public function init()
    {

        $this->path = $this->Module()->getConfigDir().DIRECTORY_SEPARATOR."files";
        $this->checkAndCreateFolder($this->path);
        $fileToGet = $this->params->get("name");
        if($fileToGet !== null){
            if(strpos($fileToGet,"/") !== false){
                $tmp = explode("/",$fileToGet);
                $project = $tmp[0];
                if(!in_array($project,$this->getProjects())){
                    throw new HttpMethodNotAllowedException("You don't have the permission to access these project files");
                }
            }
        }

    }
    private function is_image_by_mime($file_path) {
        if (file_exists($file_path)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file_path);
            finfo_close($finfo);
            return in_array($mime_type, ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
        }
        return false;
    }

    private function imageToBase64($file_path) {
        if (file_exists($file_path) && is_readable($file_path)) {
            $image_data = file_get_contents($file_path);
            $base64 = base64_encode($image_data);

            // Get the MIME type of the image
            $mime_type = mime_content_type($file_path);

            // Return the full data URI
            return "data:$mime_type;base64,$base64";
        }
        return null;
    }
    public function uploadAction()
    {
        if(!$this->auth->hasPermission('customdocs/file/upload')){
            throw new HttpException(401,"Not allowed!");
        }

        $this->createTabs()->activate("customdocs/file/upload");
        $title = $this->translate('Upload a file');
        $this->setTitle($title);
        $this->view->headline= Html::tag('h1', null, $title);
        $form = (new FileUploadForm());
        $form->handleRequest();

        $this->view->form= $form;
    }

    protected function renderMd($path, $url, $imageUrl = null, array $urlParams = array())
    {
        $parser = new MdParser($path);
        $section = new MdRenderer($parser->getDocTree());
        return $section
            ->setHighlightSearch($this->params->get('highlight-search'))
            ->setImageUrl($imageUrl)
            ->setUrl($url)
            ->setUrlParams($urlParams);

    }

    public function viewAction()
    {
        //permission removed to use this in dashboards
        //$this->assertPermission('customdocs/file/view');

        $this->addTitleTab($this->translate('View'));

        $fileToGet = $this->params->shift('name');
        $filePath = $this->path.DIRECTORY_SEPARATOR.$fileToGet;
        if (strpos(realpath($filePath), $this->path) !== false && file_exists($filePath)) {
            $fileContent = file_get_contents($filePath);
            if($this->is_image_by_mime($filePath)){
                $data = Html::tag('img',['src'=>$this->imageToBase64($filePath),'width'=>'100%', 'alt'=>"Embedded img"]);
            }elseif(strpos($filePath,".pdf") )
            {

                $data= Html::tag('embed',['src'=>$this->imageToBase64($filePath),'width'=>'100%','height'=>'600px', 'type'=>"application/pdf"]);

            }elseif(strpos($filePath,".md") )
            {

                $data= (new PlainHtml())->setContent($this->renderMd($filePath,""));

            }
            else{
                $data= Html::tag('pre',null,$fileContent);
            }

            $this->addContent($data);
            return;
        }
        throw new HttpException(401,"Don't do this again...");

    }

    public function editAction()
    {

        $user = $this->Auth()->getUser()->getUsername();

        $this->view->name = $name = $this->params->getRequired('name');
            $this->view->title = sprintf('%s Custom Doc: %s', $this->translate('Edit'), $this->params->getRequired('name'));

            // Check if the user has permissions/restrictions for this View
        $filePath = $this->path.DIRECTORY_SEPARATOR.$name;

        if (strpos(realpath($filePath), $this->path) !== false && file_exists($filePath)) {

            $this->view->filePath = realpath($filePath);
            $this->view->filename = $name;
        }else{
            Logger::error($user." tried path traversal in customdocs/FileController");
            throw new HttpNotFoundException("File not found");
        }

        $this->view->form = $form = new EditForm($name);
        $form->setText(file_get_contents($filePath));
        $form->setStorePath($this->path);

        $form->handleRequest();
        $this->_helper->viewRenderer->setRender('file/cedit', null, true);
    }



    public function indexAction()
    {
        $this->assertPermission('customdocs/file');
        $this->addTitleTab($this->translate('Files'));

        if ($this->hasPermission('customdocs/file/upload')) {
            $this->addControl(
                (new ButtonLink($this->translate('Upload'), \ipl\Web\Url::fromPath('customdocs/file/upload'), 'plus'))
                    ->openInModal()
            );
        }
        $directory = $this->path;
        $files = $this->fetchFileList();


        $data =[];
        foreach ($files as $file) {
            $item = ['name'=>$file['name'], 'size'=>$file['size'], 'project'=>$file['project'], 'relativePath'=>$file['relativePath']];
            $data[]= (object) $item;
        }

        $this->addContent((new FilesTable())->setData($data));


    }
    public function deleteAction()
    {
        $this->assertPermission('customdocs/file/delete');
        $fileToGet = $this->params->getRequired('name');
        $filePath = $this->path.DIRECTORY_SEPARATOR.$fileToGet;
        if (strpos(realpath($filePath), $this->path) !== false && file_exists($filePath)) {
            unlink($filePath);
            $this->redirect('customdocs/file');
        }
        $this->addContent(Html::tag('p','File not found'));

    }
    public function downloadAction()
    {
        $this->assertPermission('customdocs/file/download');
        $fileToGet = $this->params->getRequired('name');
        $filePath = $this->path.DIRECTORY_SEPARATOR.$fileToGet;
        $filename = basename($filePath);
        if (strpos(realpath($filePath), $this->path) !== false && file_exists($filePath)) {

            $filePath = realpath($filePath);

                ob_get_clean();
                header('Content-Description: File Transfer');
                header("Content-type: application/octet-stream");
                header('Content-Disposition: attachment; filename="'.$filename.'"');
                header('Content-Transfer-Encoding: binary');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
                header('Pragma: public');
                header('Content-Length: ' . filesize($filePath));
                ob_clean();
                flush();
                readfile($filePath);
                exit;

        }
        $this->addContent(Html::tag('p','File not found'));

    }
    protected function getProjects() :array
    {
        $projects_array=[];
        $projects_array[""]="Global";

        $repo =  (new ProjectIniRepository())->select();
        $projectRestrictor = new ProjectRestrictor((new ProjectIniRepository())->select());
        $projectRestrictor->applyRestrictionsToProjects($repo);
        foreach ($repo as $project) {
            $projects_array[$project->name]=$project->name;
        }
        return $projects_array;
    }
    public function fetchFileList()
    {
        $currPath = $this->path;
        $files = scanDir($currPath);
        $outFiles = array();
        foreach ($files as $key => $link) {
            if(is_dir($currPath."/".$link)){
                continue;
            }

            $file = ['path'=>$currPath."/".$link, 'name'=>$link,'size'=>filesize($currPath."/".$link),'relativePath'=> $link,'project'=>'Global'];
            $outFiles[$currPath."/".$link]=$file;

        }
        $projects = $this->getProjects();
        foreach ($projects as $project) {
            $currPath = $this->path.DIRECTORY_SEPARATOR.$project;
            if(file_exists($currPath) && is_dir($currPath)){
                $files = scanDir($currPath);

            }else{
                $files=[];
            }
            foreach ($files as $key => $link) {
                if(is_dir($currPath."/".$link)){
                    continue;
                }

                $file = ['path'=>$currPath."/".$link, 'name'=>$link,'size'=>filesize($currPath."/".$link),'relativePath'=> $project.DIRECTORY_SEPARATOR.$link, 'project'=>$project];
                $outFiles[$currPath."/".$link]=$file;

            }

        }
        foreach ($outFiles as $key=>$value){
            foreach ($this->blacklist as $ignore){
                if(strpos($key,$ignore) !== false){
                    unset($outFiles[$key]);
                }
            }
        }
        return $outFiles;


    }
    public function checkAndCreateFolder($folder){
        if (!file_exists($folder)) {
            try {
                mkdir($folder, 0755, true);
            }catch (\Throwable $e){
                Notification::error(t($folder." could not be created, create manually and / or change permissions"));
                return false;
            }

        }

        if(!is_writable($folder)){
            Notification::error(t($folder." is not writeable, please fix manually"));
            return false;
        }
        return true;
    }
    public function createTabs()
    {
        $tabs =  $this->getTabs()
            ->add('customdocs/file', [
                'label' => $this->translate('Files'),
                'url'   => 'customdocs/file'
            ]);
        if($this->auth->hasPermission('customdocs/file/upload')){
            $tabs->add('customdocs/file/upload', [
                'label' => $this->translate('Upload new File'),
                'url'   => 'customdocs/file/upload',
                'permission'=>'customdocs/file/upload'
            ]);
        }
        return $tabs;


    }

}
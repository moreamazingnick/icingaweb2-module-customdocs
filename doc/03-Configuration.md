# Configuration <a id="module-customdocs-configuration"></a>

## Module Configuration Projects <a id="module-customdocs-configuration-module"></a>

First you define projects. If your IcingaWeb2 role is restricted (not an admin) you need to assig the 
permissions for the project names as a comma seperated list in the `customdocs/filter/projects` restriction.

As an author you always have permission to access your project and you can also gibe the ownership to another user by
changing the author name.

![projects](img/projects.png)


| Option       | Required | Description         |
|--------------| -------- |---------------------|
| Project Name | **yes**  | Name of the project |
| Author Name  | **yes**  | Name of the author  |


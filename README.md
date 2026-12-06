# Ray.ObjectGrapher

_Using ObjectGrapher to visualize Ray.Di applications_

[![Object graph of FakeModule](docs/object-graph.svg)](docs/object-graph.svg)

Each box in [docs/object-graph.svg](docs/object-graph.svg) links to its source file. GitHub shows SVGs in a README as plain images, so download the SVG or [docs/index.html](docs/index.html) and open it in a browser to click through.

## Grapher
When you've written a sophisticated application, [Ray.Di](https://github.com/ray-di/Ray.Di)'s rich introspection API can describe the object graph in detail. This grapher exposes this data as an easily understandable visualization. It can show the bindings and dependencies from several classes in a complex application in a unified diagram.

## Installation
You can install the ObjectGrapher with Composer:

```shell
composer require --dev ray/object-visual-grapher
```

### Generating a .dot file
Ray.Di's grapher leans heavily on [Graphviz](https://graphviz.org/), an open source graph visualization package. It cleanly separates graph specification from visualization and layout. To produce a graph `.dot` file for a module, use the following code:

```php
use Ray\ObjectGrapher\ObjectGrapher;

$dot = (new ObjectGrapher())(new FooModule());
file_put_contents('my_injector.dot', $dot);
```

### Linking nodes to source files
Pass the base URL of your source tree and the local directory it points to. Each class and interface node then links to its source file:

```php
$dot = (new ObjectGrapher(
    sourceUrl: 'https://github.com/vendor/repo/blob/1.x',
    rootDir: dirname(__DIR__),
))(new FooModule());
file_put_contents('my_injector.dot', $dot);
```

Classes outside `rootDir`, under `rootDir/vendor/`, and built-in PHP classes are not linked.

### The .dot file
Executing the code above produces a `.dot` file that specifies a graph. Each entry in the file represents either a node or an edge in the graph. Here's an excerpt of [docs/object-graph.dot](docs/object-graph.dot):

```dot
digraph injector {
graph [rankdir=TB];
dependency_Ray_ObjectGrapher_LoggerInterface_ [style=dashed, margin=0.02, label=<<table cellspacing="0" cellpadding="5" cellborder="0" border="0"><tr><td align="left" port="header" bgcolor="#ffffff"><font point-size="11" color="#333333">Ray\\ObjectGrapher<br align="left"/></font><font color="#000000">LoggerInterface<br align="left"/></font></td></tr></table>>, shape=box, URL="https://github.com/ray-di/Ray.ObjectGrapher/blob/master/tests/Fake/LoggerInterface.php", target="_blank", tooltip="Ray\\\\ObjectGrapher\\\\LoggerInterface"]
dependency_Ray_ObjectGrapher_LoggerInterface_ -> class_Ray_ObjectGrapher_DatabaseLogger [style=dashed, arrowtail=none, arrowhead=onormal]
class_Ray_ObjectGrapher_DatabaseLogger:p_Ray_ObjectGrapher_DatabaseLogger_construct:e -> dependency_Ray_ObjectGrapher_PdoInterface_ [style=solid, arrowtail=none, arrowhead=onormal]
}
```

### Rendering the .dot file
Use the `dot` command from [Graphviz](https://graphviz.org/download/) to render the `.dot` file. SVG keeps the source links clickable:

```shell
dot -Tsvg my_injector.dot -o my_injector.svg
dot -Tpng my_injector.dot -o my_injector.png
```

`composer docs` regenerates the example in `docs/`.

#### Graph display

Edges:
   * **Solid edges** represent dependencies from implementations to the types they depend on.
   * **Dashed edges** represent bindings from types to their implementations.
   * **Double arrows** indicate that the binding or dependency is to a `Provider`.

Nodes:
   * Implementation types are given *black backgrounds*.
   * Implementation instances have *gray backgrounds*.

---
*This document is mostly taken from https://github.com/google/guice/wiki/Grapher.*

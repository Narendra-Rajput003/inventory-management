<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Response;

class ProductController extends Controller
{
    protected $filePath;

    public function __construct()
    {
        $this->filePath = storage_path('app/products.xml');
        if (!file_exists($this->filePath)) {
            @mkdir(dirname($this->filePath), 0777, true);
            file_put_contents($this->filePath, '<?xml version="1.0" encoding="UTF-8"?><products></products>');
        }
    }

    protected function loadXml()
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_file($this->filePath);
        if ($xml === false) {
            // recreate a valid root
            file_put_contents($this->filePath, '<?xml version="1.0" encoding="UTF-8"?><products></products>');
            $xml = simplexml_load_string('<?xml version="1.0" encoding="UTF-8"?><products></products>');
        }
        return $xml;
    }

    protected function saveXml($xml)
    {
        $dom = dom_import_simplexml($xml)->ownerDocument;
        $dom->formatOutput = true;
        $tmp = $dom->saveXML();
        $fp = fopen($this->filePath, 'c+');
        if (!$fp) return false;
        flock($fp, LOCK_EX);
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, $tmp);
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        return true;
    }

    protected function productsArray()
    {
        $xml = $this->loadXml();
        $items = [];
        foreach ($xml->product as $p) {
            $items[] = [
                'id' => (string)$p->id,
                'product_name' => (string)$p->product_name,
                'quantity' => (int)$p->quantity,
                'price' => (float)$p->price,
                'datetime_submitted' => (string)$p->datetime_submitted,
                'datetime_display' => date('Y-m-d H:i:s', strtotime((string)$p->datetime_submitted))
            ];
        }
        usort($items, function ($a, $b) {
            return strtotime($b['datetime_submitted']) <=> strtotime($a['datetime_submitted']);
        });
        return $items;
    }

    public function index()
    {
        return response()->json($this->productsArray());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_name' => 'required|string|max:255',
            'quantity' => 'required|integer|min:0',
            'price' => 'required|numeric|min:0'
        ]);

        $xml = $this->loadXml();
        $product = $xml->addChild('product');
        $id = uniqid('', true);
        $product->addChild('id', $id);
        $product->addChild('product_name', htmlspecialchars($validated['product_name']));
        $product->addChild('quantity', (string)$validated['quantity']);
        $product->addChild('price', (string)$validated['price']);
        $product->addChild('datetime_submitted', date('c'));

        if (!$this->saveXml($xml)) {
            return response()->json(['message' => 'Failed to save data'], 500);
        }

        return response()->json(['message' => 'Created', 'item' => [
            'id' => $id,
            'product_name' => $validated['product_name'],
            'quantity' => (int)$validated['quantity'],
            'price' => (float)$validated['price'],
            'datetime_submitted' => date('c'),
            'datetime_display' => date('Y-m-d H:i:s')
        ]], 201);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'product_name' => 'sometimes|required|string|max:255',
            'quantity' => 'sometimes|required|integer|min:0',
            'price' => 'sometimes|required|numeric|min:0'
        ]);

        $xml = $this->loadXml();
        $found = false;
        foreach ($xml->product as $p) {
            if ((string)$p->id === (string)$id) {
                if (isset($validated['product_name'])) $p->product_name = htmlspecialchars($validated['product_name']);
                if (isset($validated['quantity'])) $p->quantity = (string)$validated['quantity'];
                if (isset($validated['price'])) $p->price = (string)$validated['price'];
                $found = true;
                break;
            }
        }

        if (!$found) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        if (!$this->saveXml($xml)) {
            return response()->json(['message' => 'Failed to save data'], 500);
        }

        return response()->json(['message' => 'Updated']);
    }

    public function destroy($id)
    {
        $xml = $this->loadXml();
        $found = false;
        // remove matching nodes
        $i = 0;
        foreach ($xml->product as $p) {
            if ((string)$p->id === (string)$id) {
                unset($xml->product[$i]);
                $found = true;
                break;
            }
            $i++;
        }

        if (!$found) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        if (!$this->saveXml($xml)) {
            return response()->json(['message' => 'Failed to save data'], 500);
        }

        return response()->json(['message' => 'Deleted']);
    }

    public function export($format = 'xml')
    {
        $format = strtolower($format ?? 'xml');
        if ($format === 'xml') {
            return response()->download($this->filePath, 'products.xml', ['Content-Type' => 'application/xml']);
        }

        if ($format === 'csv') {
            $items = $this->productsArray();
            $callback = function () use ($items) {
                $fh = fopen('php://output', 'w');
                fputcsv($fh, ['Product Name', 'Quantity', 'Price', 'Datetime Submitted', 'Total Value']);
                foreach ($items as $it) {
                    fputcsv($fh, [$it['product_name'], $it['quantity'], number_format($it['price'], 2, '.', ''), $it['datetime_submitted'], number_format($it['quantity'] * $it['price'], 2, '.', '')]);
                }
                fclose($fh);
            };
            return response()->stream($callback, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="products.csv"']);
        }

        return response()->json(['message' => 'Unsupported export format'], 400);
    }
}

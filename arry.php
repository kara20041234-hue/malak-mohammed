<?php


// إنشاء المصفوفات


$arr = array(1, 2, 3, 4);
$arr2 = [5, 6, 7, 8];

echo "Original Arrays:\n";
print_r($arr);
print_r($arr2);
echo "</pre>";

// 2. دمج المصفوفات


$merged = array_merge($arr, $arr2);
echo "\nMerged Array:\n";
print_r($merged);
echo "</pre>";

// 3. إضافة قيم للمصفوفة


$arr[] = 10; // إضافة في النهاية
array_push($arr, 20, 30); // إضافة قيم جديدة

echo "\nAfter Adding Values:\n";
print_r($arr);
echo "</pre>";

// 4. حذف عناصر


array_pop($arr); // حذف آخر عنصر
array_shift($arr); // حذف أول عنصر

echo "\nAfter Removing (pop + shift):\n";
print_r($arr);
echo "</pre>";
// ==========================
// 5. تقطيع المصفوفة
// ==========================

$slice = array_slice($merged, 2, 3);
echo "\nSliced Array (index 2, length 3):\n";
print_r($slice);
echo "</pre>";
// ==========================
// 6. البحث داخل المصفوفة
// ==========================
echo "</pre>";
$check = in_array(6, $merged);
echo "\nDoes array contain 6? ";
echo $check ? "YES\n" : "NO\n";

$pos = array_search(7, $merged);
echo "Position of 7: $pos\n";
echo "</pre>";
// ==========================
// 7. ترتيب المصفوفات
// ==========================
echo "</pre>";
$sortArr = [4, 2, 8, 1];
sort($sortArr); // تصاعدي

echo "\nSorted Ascending:\n";
print_r($sortArr);

rsort($sortArr); // تنازلي
echo "Sorted Descending:\n";
print_r($sortArr);

// ترتيب حسب المفتاح (key)
$assoc = ["name" => "Malak", "age" => 20, "id" => 5];

ksort($assoc);
echo "\nSort by Keys Asc:\n";
print_r($assoc);

krsort($assoc);
echo "Sort by Keys Desc:\n";
print_r($assoc);

// ترتيب حسب القيمة (value)
asort($assoc);
echo "Sort by Values Asc:\n";
print_r($assoc);

arsort($assoc);
echo "Sort by Values Desc:\n";
print_r($assoc);

// ==========================
// 8. عكس المصفوفة
// ==========================

$rev = array_reverse($arr2);
echo "\nReversed array:\n";
print_r($rev);

// ==========================
// 9. إزالة التكرار
// ==========================

$dup = [1, 2, 2, 3, 4, 4, 5];
$unique = array_unique($dup);

echo "\nUnique Values:\n";
print_r($unique);

// ==========================
// 10. جمع، طرح، فرق بين المصفوفات
// ==========================

$diff = array_diff($arr, $arr2);
echo "\nArray Difference (arr - arr2):\n";
print_r($diff);

$intersect = array_intersect($arr, $arr2);
echo "\nIntersection:\n";
print_r($intersect);

// ==========================
// 11. تطبيق دالة على كل عنصر
// ==========================

$map = array_map(function($x){
    return $x * 2;
}, $arr);

echo "\nArray after map (*2):\n";
print_r($map);

// ==========================
// 12. فلترة المصفوفة
// ==========================

$filter = array_filter($arr, function($x){
    return $x > 5;
});

echo "\nValues > 5:\n";
print_r($filter);

// ==========================
// 13. تحويل نص لمصفوفة والعكس
// ==========================

$str = "apple,banana,mango";
$explode = explode(",", $str);

echo "\nExplode string to array:\n";
print_r($explode);

$implode = implode("-", $explode);
echo "Implode array to string:\n$implode\n";

// ==========================
// 14. حساب طول المصفوفة
// ==========================

echo "\nArray Length:\n";
echo count($arr) . "\n";

// ==========================
// 15. استخراج المفاتيح والقيم
// ==========================

echo "\nKeys:\n";
print_r(array_keys($assoc));

echo "Values:\n";
print_r(array_values($assoc));
echo "</pre>";

?>



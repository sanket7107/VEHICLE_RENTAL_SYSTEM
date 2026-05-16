from pathlib import Path

path = Path('admin/fraud_detection.php')
text = path.read_text(encoding='utf-8')
start = text.find('?>\n    b1.end_date as end1,')
end = text.find('\n<!DOCTYPE html>', start)
print('start', start, 'end', end)
if start != -1 and end != -1:
    before = text[:start+3]
    after = text[end+1:]
    path.write_text(before + after, encoding='utf-8')
    print('Removed duplicate block')
else:
    print('Did not find exact duplicate markers')

# Category/Tag Input Field Fix Examples

## Problem: Input field loses focus after each word

This usually happens in React when:
1. Components re-render unnecessarily
2. Event handlers are recreated on every render
3. Missing key props or controlled component issues

## Common Problematic Patterns:

### ❌ WRONG: Creates new function on every render
```javascript
const CategoryForm = () => {
  const [formData, setFormData] = useState({ name: '', description: '' });

  return (
    <input
      type="text"
      value={formData.name}
      onChange={(e) => setFormData({...formData, name: e.target.value})} // ❌ New function each render
      placeholder="Category Name"
    />
  );
};
```

### ❌ WRONG: Component defined inside render
```javascript
const CategoryManager = () => {
  const [categories, setCategories] = useState([]);
  
  // ❌ This component is recreated on every render!
  const CategoryForm = () => (
    <input onChange={handleChange} />
  );

  return <CategoryForm />;
};
```

### ❌ WRONG: Missing key or unstable key
```javascript
{categories.map((cat, index) => (
  <CategoryItem key={index} category={cat} /> // ❌ Index as key causes issues
))}
```

## ✅ CORRECT Solutions:

### Solution 1: Use useCallback for event handlers
```javascript
const CategoryForm = () => {
  const [formData, setFormData] = useState({ name: '', description: '' });

  const handleNameChange = useCallback((e) => {
    setFormData(prev => ({ ...prev, name: e.target.value }));
  }, []);

  const handleDescriptionChange = useCallback((e) => {
    setFormData(prev => ({ ...prev, description: e.target.value }));
  }, []);

  return (
    <div>
      <input
        type="text"
        value={formData.name}
        onChange={handleNameChange}
        placeholder="Category Name"
      />
      <textarea
        value={formData.description}
        onChange={handleDescriptionChange}
        placeholder="Category Description"
      />
    </div>
  );
};
```

### Solution 2: Individual state variables with useCallback
```javascript
const CategoryForm = () => {
  const [categoryName, setCategoryName] = useState('');
  const [categoryDescription, setCategoryDescription] = useState('');

  const handleNameChange = useCallback((e) => {
    setCategoryName(e.target.value);
  }, []);

  const handleDescriptionChange = useCallback((e) => {
    setCategoryDescription(e.target.value);
  }, []);

  return (
    <div>
      <input
        type="text"
        value={categoryName}
        onChange={handleNameChange}
        placeholder="Category Name"
      />
      <textarea
        value={categoryDescription}
        onChange={handleDescriptionChange}
        placeholder="Category Description"
      />
    </div>
  );
};
```

### Solution 3: Memoize the entire component
```javascript
const CategoryForm = React.memo(() => {
  const [categoryName, setCategoryName] = useState('');
  
  const handleChange = useCallback((e) => {
    setCategoryName(e.target.value);
  }, []);

  return (
    <input
      type="text"
      value={categoryName}
      onChange={handleChange}
      placeholder="Category Name"
    />
  );
});
```

### Solution 4: For forms with multiple fields
```javascript
const CategoryForm = () => {
  const [formData, setFormData] = useState({
    name: '',
    description: '',
    color: '#000000',
    isActive: true
  });

  const handleInputChange = useCallback((e) => {
    const { name, value, type, checked } = e.target;
    setFormData(prev => ({
      ...prev,
      [name]: type === 'checkbox' ? checked : value
    }));
  }, []);

  return (
    <form>
      <input
        type="text"
        name="name"
        value={formData.name}
        onChange={handleInputChange}
        placeholder="Category Name"
      />
      <textarea
        name="description"
        value={formData.description}
        onChange={handleInputChange}
        placeholder="Description"
      />
      <input
        type="color"
        name="color"
        value={formData.color}
        onChange={handleInputChange}
      />
      <input
        type="checkbox"
        name="isActive"
        checked={formData.isActive}
        onChange={handleInputChange}
      />
    </form>
  );
};
```

## Debugging Steps:

1. **Add console.logs to check for re-renders:**
```javascript
const CategoryForm = () => {
  console.log('CategoryForm re-rendered'); // Should only log once, not on every keystroke
  
  const handleChange = useCallback((e) => {
    console.log('Input changed:', e.target.value);
    // Your logic here
  }, []);
  
  return <input onChange={handleChange} />;
};
```

2. **Check if parent component is re-rendering unnecessarily**
3. **Ensure stable key props in lists**
4. **Make sure all inputs are properly controlled components**

## Quick Test:
Replace your current input with this simple version to test:

```javascript
const [testInput, setTestInput] = useState('');

const handleTestChange = useCallback((e) => {
  setTestInput(e.target.value);
}, []);

return (
  <input
    type="text"
    value={testInput}
    onChange={handleTestChange}
    placeholder="Test input - type multiple words"
  />
);
```

If this works, the problem is in your existing component structure.
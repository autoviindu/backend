// QUICK FIX TEMPLATE for Category/Tag Forms
// Copy this pattern to your category and tag creation components

import React, { useState, useCallback } from 'react';

const CategoryForm = () => {
  // Separate state for each field
  const [categoryName, setCategoryName] = useState('');
  const [categoryDescription, setCategoryDescription] = useState('');
  const [categoryColor, setCategoryColor] = useState('#3498db');
  const [isActive, setIsActive] = useState(true);

  // Memoized event handlers - THIS IS THE KEY FIX!
  const handleNameChange = useCallback((e) => {
    setCategoryName(e.target.value);
  }, []);

  const handleDescriptionChange = useCallback((e) => {
    setCategoryDescription(e.target.value);
  }, []);

  const handleColorChange = useCallback((e) => {
    setCategoryColor(e.target.value);
  }, []);

  const handleActiveChange = useCallback((e) => {
    setIsActive(e.target.checked);
  }, []);

  const handleSubmit = useCallback(async (e) => {
    e.preventDefault();
    
    const categoryData = {
      name: categoryName,
      description: categoryDescription,
      color: categoryColor,
      is_active: isActive
    };

    try {
      // Your API call here
      const response = await fetch('/api/v1/admin/categories', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${yourToken}`
        },
        body: JSON.stringify(categoryData)
      });

      if (response.ok) {
        // Reset form
        setCategoryName('');
        setCategoryDescription('');
        setCategoryColor('#3498db');
        setIsActive(true);
        // Show success message
      }
    } catch (error) {
      console.error('Error creating category:', error);
    }
  }, [categoryName, categoryDescription, categoryColor, isActive]);

  return (
    <form onSubmit={handleSubmit}>
      <div>
        <label htmlFor="categoryName">Category Name:</label>
        <input
          id="categoryName"
          type="text"
          value={categoryName}
          onChange={handleNameChange}
          placeholder="Enter category name with multiple words"
          required
        />
      </div>

      <div>
        <label htmlFor="categoryDescription">Description:</label>
        <textarea
          id="categoryDescription"
          value={categoryDescription}
          onChange={handleDescriptionChange}
          placeholder="Enter category description"
        />
      </div>

      <div>
        <label htmlFor="categoryColor">Color:</label>
        <input
          id="categoryColor"
          type="color"
          value={categoryColor}
          onChange={handleColorChange}
        />
      </div>

      <div>
        <label>
          <input
            type="checkbox"
            checked={isActive}
            onChange={handleActiveChange}
          />
          Active
        </label>
      </div>

      <button type="submit">Create Category</button>
    </form>
  );
};

// Same pattern for TagForm
const TagForm = () => {
  const [tagName, setTagName] = useState('');
  const [tagColor, setTagColor] = useState('#e74c3c');

  const handleNameChange = useCallback((e) => {
    setTagName(e.target.value);
  }, []);

  const handleColorChange = useCallback((e) => {
    setTagColor(e.target.value);
  }, []);

  const handleSubmit = useCallback(async (e) => {
    e.preventDefault();
    // Your tag creation logic here
  }, [tagName, tagColor]);

  return (
    <form onSubmit={handleSubmit}>
      <input
        type="text"
        value={tagName}
        onChange={handleNameChange}
        placeholder="Enter tag name"
        required
      />
      <input
        type="color"
        value={tagColor}
        onChange={handleColorChange}
      />
      <button type="submit">Create Tag</button>
    </form>
  );
};

export { CategoryForm, TagForm };
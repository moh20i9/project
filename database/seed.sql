-- Seed initial data
INSERT INTO users (email, password_hash, name, xp, level) VALUES
('demo@example.com', '$2y$10$9KpYB3fP4J0c1vYTXa9c7u7Yq6f5wQ3Zx2gVt1xY0I6uQkX8apT2a', 'Demo User', 100, 2);
-- password is: DemoPass123

INSERT INTO exercises (slug, title, language, difficulty, description, starter_code, reference_solution, test_cases) VALUES
('two-sum-js', 'Two Sum', 'javascript', 'easy', 'Given an array of integers nums and an integer target, return indices of the two numbers such that they add up to target.',
'function twoSum(nums, target) {\n  // write your code\n}\n',
'function twoSum(nums, target) {\n  const map = new Map();\n  for (let i = 0; i < nums.length; i++) {\n    const complement = target - nums[i];\n    if (map.has(complement)) return [map.get(complement), i];\n    map.set(nums[i], i);\n  }\n  return [];\n}\n',
JSON_ARRAY(JSON_OBJECT('input', JSON_ARRAY(JSON_ARRAY(2,7,11,15), 9), 'output', JSON_ARRAY(0,1))));

INSERT INTO badges (code, name, description, icon) VALUES
('FIRST_SOLVE', 'First Solve', 'Solved your first exercise', 'first_solve.png'),
('WEEKLY_WARRIOR', 'Weekly Warrior', 'Completed a weekly challenge', 'weekly.png');

INSERT INTO weekly_challenges (title, description, start_date, end_date, target_count, language_filter) VALUES
('JS Sprint', 'Solve 3 JS exercises this week', DATE(NOW()), DATE_ADD(DATE(NOW()), INTERVAL 7 DAY), 3, 'javascript');

INSERT INTO questions (subject, difficulty, prompt, choices, correct_answer, explanation) VALUES
('python', 'easy', 'What is the output of print(type([]))?', JSON_ARRAY('list', '<class list>', '<class \"list\">', '[]'), '<class \"list\">', 'In Python, type([]) returns <class \"list\">');

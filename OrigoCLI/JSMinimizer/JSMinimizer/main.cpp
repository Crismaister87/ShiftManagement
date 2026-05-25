#include <vector>

#include "JSMinimizer.h"
#include "xml/rapidxml.hpp"

int main()
{
	std::ifstream settingsFile("..\\settings.xml", std::ios::binary);
	if (!settingsFile.is_open())
		return 1;

	std::vector<char> buffer((std::istreambuf_iterator<char>(settingsFile)), std::istreambuf_iterator<char>());
	buffer.push_back('\0');

	rapidxml::xml_document<> xml;
	try
	{
		xml.parse<0>(&buffer[0]);
	}
	catch (const rapidxml::parse_error& e)
	{
		std::cerr << "Parse error: " << e.what() << std::endl;
		return 1;
	}

	rapidxml::xml_node<>* root = xml.first_node();
	if (root) {
		rapidxml::xml_node<>* jsFiles = root->first_node("javascriptFiles");
		if (jsFiles)
		{
			rapidxml::xml_node<>* jsFile = jsFiles->first_node("file");
			while(jsFile)
			{
				std::string jsFilePath = jsFile->value();
				std::cout << std::endl << "Minimizing file: " << jsFilePath << std::endl;

				JSMinimizer jsM(jsFilePath);
				jsM.Minimize();

				std::cout << "Done!" << std::endl;
				jsFile = jsFile->next_sibling("file");
			}
		}
	}
}
